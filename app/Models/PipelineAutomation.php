<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class PipelineAutomation
{
    public const TRIGGERS = [
        'quote_unanswered_3d' => 'Quotation Unanswered for 3+ Days',
        'deal_idle_7d' => 'CRM Deal Stale with No Activity for 7+ Days',
        'sample_delivered_3d' => 'Sample Delivered 3+ Days Without Buyer Review',
        'order_shipped' => 'Order Cargo In-Transit Auto Milestone Alert'
    ];

    public const ACTIONS = [
        'create_task' => 'Auto-generate CRM Follow-up Task',
        'send_notification' => 'Dispatch In-App Notification',
        'apply_discount' => 'Generate Auto-Discount Prompt (5%)',
        'escalate' => 'Escalate to Sales Director'
    ];

    /**
     * Get all pipeline automation rules for a company
     */
    public function getByCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT * FROM pipeline_automations WHERE company_id = ? ORDER BY id DESC",
            [$companyId]
        );
    }

    /**
     * Create a pipeline automation trigger
     */
    public function createTrigger(array $data): int
    {
        $payload = !empty($data['action_payload']) ? json_encode($data['action_payload'], JSON_UNESCAPED_UNICODE) : null;

        return (int)Database::insert('pipeline_automations', [
            'company_id' => (int)$data['company_id'],
            'title' => trim((string)$data['title']),
            'trigger_event' => $data['trigger_event'],
            'action_type' => $data['action_type'],
            'action_payload' => $payload,
            'status' => $data['status'] ?? 'active'
        ]);
    }

    /**
     * Toggle active/paused status
     */
    public function toggleStatus(int $id, int $companyId): bool
    {
        $current = Database::fetchOne(
            "SELECT status FROM pipeline_automations WHERE id = ? AND company_id = ?",
            [$id, $companyId]
        );
        if (!$current) {
            return false;
        }

        $newStatus = ($current['status'] === 'active') ? 'paused' : 'active';
        return Database::execute(
            "UPDATE pipeline_automations SET status = ? WHERE id = ? AND company_id = ?",
            [$newStatus, $id, $companyId]
        );
    }

    /**
     * Delete an automation trigger
     */
    public function deleteTrigger(int $id, int $companyId): bool
    {
        return Database::execute(
            "DELETE FROM pipeline_automations WHERE id = ? AND company_id = ?",
            [$id, $companyId]
        );
    }

    /**
     * Execute batch scan of automation rules and trigger actions
     */
    public function runAutomations(int $companyId): array
    {
        $activeRules = Database::fetchAll(
            "SELECT * FROM pipeline_automations WHERE company_id = ? AND status = 'active'",
            [$companyId]
        );

        $executed = [];

        foreach ($activeRules as $rule) {
            $trigger = $rule['trigger_event'];

            if ($trigger === 'quote_unanswered_3d') {
                // Find quotes submitted by this company >= 3 days ago with status 'submitted'
                $staleQuotes = Database::fetchAll(
                    "SELECT q.*, r.title as rfq_title
                     FROM quotations q
                     INNER JOIN rfqs r ON r.id = q.rfq_id
                     WHERE q.supplier_company_id = ? AND q.status = 'submitted' AND q.created_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)
                     LIMIT 5",
                    [$companyId]
                );

                foreach ($staleQuotes as $quote) {
                    $this->executeAction($companyId, $rule, "Quote #{$quote['id']} for '{$quote['rfq_title']}' has no buyer reply after 3 days.", (int)$quote['id']);
                    $executed[] = "Follow-up triggered for Quote #{$quote['id']}";
                }
            }

            if ($trigger === 'deal_idle_7d') {
                // Find CRM deals with no activity for 7 days
                $idleDeals = Database::fetchAll(
                    "SELECT d.*, c.customer_name
                     FROM crm_deals d
                     INNER JOIN crm_customers c ON c.id = d.customer_id
                     WHERE d.company_id = ? AND d.stage IN ('lead', 'interested', 'negotiation')
                       AND d.updated_at <= DATE_SUB(NOW(), INTERVAL 7 DAY)
                     LIMIT 5",
                    [$companyId]
                );

                foreach ($idleDeals as $deal) {
                    $this->executeAction($companyId, $rule, "Deal '{$deal['title']}' ({$deal['customer_name']}) has been idle for 7 days.", (int)$deal['id']);
                    $executed[] = "Deal reactivation triggered for '{$deal['title']}'";
                }
            }

            if ($trigger === 'sample_delivered_3d') {
                // Find samples delivered >= 3 days ago without buyer evaluation
                $pendingSamples = Database::fetchAll(
                    "SELECT s.*, p.title as product_title
                     FROM sample_requests s
                     INNER JOIN products p ON p.id = s.product_id
                     WHERE s.supplier_company_id = ? AND s.status = 'delivered'
                       AND s.updated_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)
                     LIMIT 5",
                    [$companyId]
                );

                foreach ($pendingSamples as $sample) {
                    $this->executeAction($companyId, $rule, "Delivered sample '{$sample['product_title']}' (#{$sample['sample_number']}) awaiting buyer review.", (int)$sample['id']);
                    $executed[] = "Sample follow-up triggered for #{$sample['sample_number']}";
                }
            }
        }

        return $executed;
    }

    /**
     * Dispatch action: create task or log notification
     */
    private function executeAction(int $companyId, array $rule, string $contextMsg, int $referenceId): void
    {
        $action = $rule['action_type'];

        if ($action === 'create_task') {
            // Auto create task in crm_tasks
            Database::insert('crm_tasks', [
                'company_id' => $companyId,
                'title' => '[Auto-Task] ' . $rule['title'] . ': ' . mb_substr($contextMsg, 0, 80),
                'description' => $contextMsg . ' Automated trigger: ' . (self::TRIGGERS[$rule['trigger_event']] ?? $rule['trigger_event']),
                'due_date' => date('Y-m-d', strtotime('+1 day')),
                'is_completed' => 0
            ]);
        } elseif ($action === 'send_notification') {
            // Find company owner/members
            $members = Database::fetchAll("SELECT user_id FROM company_users WHERE company_id = ? LIMIT 1", [$companyId]);
            if (!empty($members)) {
                $notifModel = new Notification();
                $notifModel->send(
                    (int)$members[0]['user_id'],
                    $companyId,
                    'Automation Trigger: ' . $rule['title'],
                    $contextMsg,
                    '/automation'
                );
            }
        }

        // Increment execution count
        Database::execute(
            "UPDATE pipeline_automations SET execution_count = execution_count + 1 WHERE id = ?",
            [(int)$rule['id']]
        );

        // Record automation log
        Database::insert('automation_logs', [
            'company_id' => $companyId,
            'automation_type' => 'pipeline_trigger',
            'reference_id' => $referenceId,
            'action_executed' => "Trigger '{$rule['title']}' executed: " . (self::ACTIONS[$action] ?? $action),
            'status' => 'success',
            'details' => $contextMsg
        ]);
    }

    /**
     * Get recent automation logs
     */
    public function getLogs(int $companyId, int $limit = 25): array
    {
        return Database::fetchAll(
            "SELECT * FROM automation_logs WHERE company_id = ? ORDER BY id DESC LIMIT ?",
            [$companyId, $limit]
        );
    }
}
