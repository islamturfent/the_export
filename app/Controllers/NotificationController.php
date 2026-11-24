<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Notification;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;

class NotificationController extends Controller
{
    private Notification $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new Notification();
    }

    public function index(Request $request): void
    {
        $userId = (int)Auth::id();
        $notifications = $this->notificationModel->getForUser($userId, 50);

        $this->render('notifications/index', [
            'title' => 'Notifications & Activity Alerts | ' . __('app_name'),
            'notifications' => $notifications,
        ], 'layouts/app');
    }

    public function markRead(Request $request, int $id): void
    {
        $userId = (int)Auth::id();
        $this->notificationModel->markAsRead($id, $userId);

        if ($request->isAjax()) {
            Response::json(['status' => 'success']);
        }

        $this->redirect('/notifications');
    }

    public function markAllRead(Request $request): void
    {
        $userId = (int)Auth::id();
        $this->notificationModel->markAllAsRead($userId);
        $this->redirect('/notifications');
    }
}
