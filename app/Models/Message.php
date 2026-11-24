<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Message extends Model
{
    protected string $table = 'messages';

    public function getMessages(int $conversationId): array
    {
        $sql = "SELECT m.*,
                       u.first_name, u.last_name, u.email as user_email,
                       c.name as sender_company_name
                FROM {$this->table} m
                INNER JOIN users u ON u.id = m.sender_user_id
                INNER JOIN companies c ON c.id = m.sender_company_id
                WHERE m.conversation_id = ?
                ORDER BY m.id ASC";

        return Database::fetchAll($sql, [$conversationId]);
    }

    public function send(int $conversationId, int $senderCompanyId, int $senderUserId, string $message, ?string $attachmentUrl = null): int
    {
        $sql = "INSERT INTO {$this->table} (conversation_id, sender_company_id, sender_user_id, message, attachment_url, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, 0, ?)";
        $now = date('Y-m-d H:i:s');
        Database::execute($sql, [$conversationId, $senderCompanyId, $senderUserId, $message, $attachmentUrl, $now]);

        $msgId = (int)Database::getConnection()->lastInsertId();

        // Update conversation last_message_at
        $convModel = new Conversation();
        $convModel->updateLastMessage($conversationId);

        return $msgId;
    }

    public function markAsRead(int $conversationId, int $readingCompanyId): void
    {
        $sql = "UPDATE {$this->table}
                SET is_read = 1
                WHERE conversation_id = ? AND sender_company_id != ? AND is_read = 0";
        Database::execute($sql, [$conversationId, $readingCompanyId]);
    }
}
