<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class LeadRoutingRule
{
    /**
     * Get all lead routing rules for a tenant company
     */
    public function getByCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT lrr.*, c.name as category_name, u.first_name, u.last_name
             FROM lead_routing_rules lrr
             LEFT JOIN categories c ON c.id = lrr.category_id
             LEFT JOIN users u ON u.id = lrr.assigned_user_id
             WHERE lrr.company_id = ?
             ORDER BY lrr.priority ASC, lrr.id DESC",
            [$companyId]
        );
    }

    /**
     * Create a new routing rule
     */
    public function createRule(array $data): int
    {
        return (int)Database::insert('lead_routing_rules', [
            'company_id' => (int)$data['company_id'],
            'rule_name' => trim((string)$data['rule_name']),
            'event_trigger' => $data['event_trigger'] ?? 'new_rfq',
            'country_code' => !empty($data['country_code']) ? strtoupper(trim((string)$data['country_code'])) : null,
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'min_value' => (float)($data['min_value'] ?? 0.0),
            'assigned_user_id' => !empty($data['assigned_user_id']) ? (int)$data['assigned_user_id'] : null,
            'priority' => max(1, (int)($data['priority'] ?? 1)),
            'status' => $data['status'] ?? 'active',
            'action_type' => $data['action_type'] ?? 'auto_assign'
        ]);
    }

    /**
     * Update rule status (active / paused)
     */
    public function updateStatus(int $id, int $companyId, string $status): bool
    {
        return Database::execute(
            "UPDATE lead_routing_rules SET status = ? WHERE id = ? AND company_id = ?",
            [$status, $id, $companyId]
        );
    }

    /**
     * Delete a rule
     */
    public function deleteRule(int $id, int $companyId): bool
    {
        return Database::execute(
            "DELETE FROM lead_routing_rules WHERE id = ? AND company_id = ?",
            [$id, $companyId]
        );
    }

    /**
     * Find best matching routing rule for incoming RFQ or Inquiry
     */
    public function findMatchingRule(int $companyId, array $context): ?array
    {
        $country = !empty($context['country_code']) ? strtoupper(trim((string)$context['country_code'])) : null;
        $catId = !empty($context['category_id']) ? (int)$context['category_id'] : null;
        $val = (float)($context['value'] ?? 0.0);
        $trigger = $context['event_trigger'] ?? 'new_rfq';

        $rules = Database::fetchAll(
            "SELECT * FROM lead_routing_rules
             WHERE company_id = ? AND status = 'active' AND event_trigger = ?
             ORDER BY priority ASC, id DESC",
            [$companyId, $trigger]
        );

        foreach ($rules as $rule) {
            // Check country match
            if (!empty($rule['country_code']) && $rule['country_code'] !== $country) {
                continue;
            }
            // Check category match
            if (!empty($rule['category_id']) && $rule['category_id'] !== $catId) {
                continue;
            }
            // Check min value
            if ((float)$rule['min_value'] > 0 && $val < (float)$rule['min_value']) {
                continue;
            }

            return $rule;
        }

        return null;
    }

    /**
     * Execute routing on an incoming lead / inquiry / RFQ
     */
    public function routeLead(int $companyId, array $payload, string $type = 'new_rfq'): ?array
    {
        $matchedRule = $this->findMatchingRule($companyId, [
            'country_code' => $payload['country_code'] ?? null,
            'category_id' => $payload['category_id'] ?? null,
            'value' => $payload['value'] ?? 0.0,
            'event_trigger' => $type
        ]);

        if (!$matchedRule) {
            Database::insert('automation_logs', [
                'company_id' => $companyId,
                'automation_type' => 'lead_routing',
                'reference_id' => !empty($payload['reference_id']) ? (int)$payload['reference_id'] : null,
                'action_executed' => 'Default Pool (No routing rule criteria matched)',
                'status' => 'skipped',
                'details' => json_encode(['payload' => $payload], JSON_UNESCAPED_UNICODE)
            ]);
            return null;
        }

        $assignedUser = null;
        if (!empty($matchedRule['assigned_user_id'])) {
            $assignedUser = Database::fetchOne(
                "SELECT id, first_name, last_name, email FROM users WHERE id = ?",
                [(int)$matchedRule['assigned_user_id']]
            );
        }

        $logMsg = "Lead auto-routed via rule '{$matchedRule['rule_name']}'" .
                  ($assignedUser ? " -> Assigned to {$assignedUser['first_name']} {$assignedUser['last_name']}" : "");

        Database::insert('automation_logs', [
            'company_id' => $companyId,
            'automation_type' => 'lead_routing',
            'reference_id' => !empty($payload['reference_id']) ? (int)$payload['reference_id'] : null,
            'action_executed' => $logMsg,
            'status' => 'success',
            'details' => json_encode([
                'rule_id' => $matchedRule['id'],
                'rule_name' => $matchedRule['rule_name'],
                'assigned_user_id' => $matchedRule['assigned_user_id']
            ], JSON_UNESCAPED_UNICODE)
        ]);

        return $matchedRule;
    }
}
