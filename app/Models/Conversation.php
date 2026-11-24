<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Conversation extends Model
{
    protected string $table = 'conversations';

    public function getByCompany(int $companyId): array
    {
        $sql = "SELECT c.*,
                       ca.name as company_a_name, ca.slug as company_a_slug, ca.country_code as company_a_country,
                       cb.name as company_b_name, cb.slug as company_b_slug, cb.country_code as company_b_country,
                       (SELECT m.message FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) as last_message_text,
                       (SELECT m.created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) as last_message_time,
                       (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_company_id != ? AND m.is_read = 0) as unread_count
                FROM {$this->table} c
                INNER JOIN companies ca ON ca.id = c.company_a_id
                INNER JOIN companies cb ON cb.id = c.company_b_id
                WHERE c.company_a_id = ? OR c.company_b_id = ?
                ORDER BY c.last_message_at DESC";

        $threads = Database::fetchAll($sql, [$companyId, $companyId, $companyId]);

        foreach ($threads as &$t) {
            $isCompA = ((int)$t['company_a_id'] === $companyId);
            $t['counterpart_company_id'] = $isCompA ? (int)$t['company_b_id'] : (int)$t['company_a_id'];
            $t['counterpart_name'] = $isCompA ? $t['company_b_name'] : $t['company_a_name'];
            $t['counterpart_slug'] = $isCompA ? $t['company_b_slug'] : $t['company_a_slug'];
            $t['counterpart_country'] = $isCompA ? $t['company_b_country'] : $t['company_a_country'];
        }

        return $threads;
    }

    public function getThread(int $conversationId, int $companyId): ?array
    {
        $sql = "SELECT c.*,
                       ca.name as company_a_name, ca.slug as company_a_slug, ca.country_code as company_a_country,
                       cb.name as company_b_name, cb.slug as company_b_slug, cb.country_code as company_b_country
                FROM {$this->table} c
                INNER JOIN companies ca ON ca.id = c.company_a_id
                INNER JOIN companies cb ON cb.id = c.company_b_id
                WHERE c.id = ? AND (c.company_a_id = ? OR c.company_b_id = ?)";

        $conv = Database::fetchOne($sql, [$conversationId, $companyId, $companyId]);
        if (!$conv) {
            return null;
        }

        $isCompA = ((int)$conv['company_a_id'] === $companyId);
        $conv['counterpart_company_id'] = $isCompA ? (int)$conv['company_b_id'] : (int)$conv['company_a_id'];
        $conv['counterpart_name'] = $isCompA ? $conv['company_b_name'] : $conv['company_a_name'];
        $conv['counterpart_slug'] = $isCompA ? $conv['company_b_slug'] : $conv['company_a_slug'];
        $conv['counterpart_country'] = $isCompA ? $conv['company_b_country'] : $conv['company_a_country'];

        return $conv;
    }

    public function findOrCreate(int $myCompanyId, int $targetCompanyId, string $contextType = 'direct', ?int $contextId = null, string $subject = ''): int
    {
        $sql = "SELECT id FROM {$this->table}
                WHERE ((company_a_id = ? AND company_b_id = ?) OR (company_a_id = ? AND company_b_id = ?))
                  AND context_type = ?
                  AND (" . ($contextId ? "context_id = ?" : "context_id IS NULL") . ")
                LIMIT 1";

        $params = [$myCompanyId, $targetCompanyId, $targetCompanyId, $myCompanyId, $contextType];
        if ($contextId) {
            $params[] = $contextId;
        }

        $existing = Database::fetchOne($sql, $params);
        if ($existing) {
            return (int)$existing['id'];
        }

        if (empty($subject)) {
            $subject = 'Inquiry between companies';
        }

        $insertSql = "INSERT INTO {$this->table} (company_a_id, company_b_id, context_type, context_id, subject, last_message_at, created_at)
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
        $now = date('Y-m-d H:i:s');
        Database::execute($insertSql, [$myCompanyId, $targetCompanyId, $contextType, $contextId, $subject, $now, $now]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function updateLastMessage(int $conversationId): void
    {
        $now = date('Y-m-d H:i:s');
        Database::execute("UPDATE {$this->table} SET last_message_at = ? WHERE id = ?", [$now, $conversationId]);
    }

    public function getUnreadCount(int $companyId): int
    {
        $sql = "SELECT COUNT(*) as c
                FROM messages m
                INNER JOIN conversations c ON c.id = m.conversation_id
                WHERE (c.company_a_id = ? OR c.company_b_id = ?)
                  AND m.sender_company_id != ?
                  AND m.is_read = 0";
        $res = Database::fetchOne($sql, [$companyId, $companyId, $companyId]);
        return (int)($res['c'] ?? 0);
    }
}
