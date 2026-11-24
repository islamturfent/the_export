<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class MessageController extends Controller
{
    private Conversation $conversationModel;
    private Message $messageModel;

    public function __construct()
    {
        $this->conversationModel = new Conversation();
        $this->messageModel = new Message();
    }

    public function index(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $conversations = $this->conversationModel->getByCompany((int)$company['id']);

        $this->render('messages/index', [
            'title' => 'Direct Commercial Messages - THE EXPORT',
            'conversations' => $conversations,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function show(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $conversation = $this->conversationModel->getThread($id, (int)$company['id']);
        if (!$conversation) {
            Session::flash('error', 'Conversation thread not found or access denied.');
            $this->redirect('/messages');
            return;
        }

        // Mark counterpart messages as read
        $this->messageModel->markAsRead($id, (int)$company['id']);

        $messages = $this->messageModel->getMessages($id);
        $conversations = $this->conversationModel->getByCompany((int)$company['id']);

        $this->render('messages/show', [
            'title' => 'Thread: ' . ($conversation['subject'] ?? 'Message') . ' - THE EXPORT',
            'conversation' => $conversation,
            'messages' => $messages,
            'conversations' => $conversations,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function start(Request $request): void
    {
        $company = Auth::company();
        $user = Auth::user();
        if (!$company || !$user) {
            $this->redirect('/dashboard');
            return;
        }

        $targetCompanyId = (int)$request->input('target_company_id');
        $contextType = (string)$request->input('context_type', 'direct');
        $contextId = $request->input('context_id') ? (int)$request->input('context_id') : null;
        $subject = trim((string)$request->input('subject', 'Commercial Inquiry'));
        $initialMessage = trim((string)$request->input('message', ''));

        if ($targetCompanyId <= 0 || $targetCompanyId === (int)$company['id']) {
            Session::flash('error', 'Invalid target company selected.');
            $this->redirect('/messages');
            return;
        }

        // Verify target company exists
        $targetCompany = Database::fetchOne("SELECT id, name FROM companies WHERE id = ?", [$targetCompanyId]);
        if (!$targetCompany) {
            Session::flash('error', 'Counterpart company does not exist.');
            $this->redirect('/messages');
            return;
        }

        $convId = $this->conversationModel->findOrCreate(
            (int)$company['id'],
            $targetCompanyId,
            $contextType,
            $contextId,
            $subject
        );

        if (!empty($initialMessage)) {
            $this->messageModel->send($convId, (int)$company['id'], (int)$user['id'], $initialMessage);

            // Send notification to company members
            $targetUsers = Database::fetchAll("SELECT user_id FROM company_users WHERE company_id = ?", [$targetCompanyId]);
            $notificationModel = new Notification();
            foreach ($targetUsers as $tu) {
                $notificationModel->send(
                    (int)$tu['user_id'],
                    $targetCompanyId,
                    'New Message from ' . $company['name'],
                    mb_substr($initialMessage, 0, 100) . '...',
                    '/messages/' . $convId
                );
            }
        }

        Session::flash('success', 'Conversation thread opened.');
        $this->redirect('/messages/' . $convId);
    }

    public function send(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        $user = Auth::user();
        if (!$company || !$user) {
            $this->redirect('/dashboard');
            return;
        }

        $conversation = $this->conversationModel->getThread($id, (int)$company['id']);
        if (!$conversation) {
            Session::flash('error', 'Conversation not found.');
            $this->redirect('/messages');
            return;
        }

        $messageText = trim((string)$request->input('message', ''));
        $attachmentUrl = trim((string)$request->input('attachment_url', ''));

        if (empty($messageText) && empty($attachmentUrl)) {
            Session::flash('error', 'Cannot send an empty message.');
            $this->redirect('/messages/' . $id);
            return;
        }

        $this->messageModel->send(
            $id,
            (int)$company['id'],
            (int)$user['id'],
            $messageText,
            !empty($attachmentUrl) ? $attachmentUrl : null
        );

        // Notify counterpart company users
        $counterpartCompanyId = (int)$conversation['counterpart_company_id'];
        $targetUsers = Database::fetchAll("SELECT user_id FROM company_users WHERE company_id = ?", [$counterpartCompanyId]);
        $notificationModel = new Notification();
        foreach ($targetUsers as $tu) {
            $notificationModel->send(
                (int)$tu['user_id'],
                $counterpartCompanyId,
                'New Message from ' . $company['name'],
                mb_substr($messageText, 0, 100) . '...',
                '/messages/' . $id
            );
        }

        $this->redirect('/messages/' . $id);
    }
}
