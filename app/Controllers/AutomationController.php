<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Auth;
use Core\Session;
use Core\Database;
use App\Models\LeadRoutingRule;
use App\Models\PipelineAutomation;
use App\Models\MatchEngine;

class AutomationController extends Controller
{
    private LeadRoutingRule $routingModel;
    private PipelineAutomation $pipelineModel;
    private MatchEngine $matchEngine;

    public function __construct()
    {
        $this->routingModel = new LeadRoutingRule();
        $this->pipelineModel = new PipelineAutomation();
        $this->matchEngine = new MatchEngine();
    }

    /**
     * Automations Hub: Lead Routing Rules, Pipeline Triggers, Lead Match Radar & Execution Logs
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        // Auto index matches if none exist yet
        $matches = $this->matchEngine->getTopMatches($companyId, 10);
        if (empty($matches)) {
            $this->matchEngine->scanAndIndexMatches($companyId);
            $matches = $this->matchEngine->getTopMatches($companyId, 10);
        }

        $routingRules = $this->routingModel->getByCompany($companyId);
        $pipelineTriggers = $this->pipelineModel->getByCompany($companyId);
        $logs = $this->pipelineModel->getLogs($companyId, 15);

        $teamMembers = Database::fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email
             FROM users u
             INNER JOIN company_users cu ON cu.user_id = u.id
             WHERE cu.company_id = ?
             ORDER BY u.first_name ASC",
            [$companyId]
        );

        $categories = Database::fetchAll("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name ASC");

        $this->render('automation/index', [
            'title' => 'B2B Trade Automations & Lead Routing Hub | ' . __('app_name'),
            'company' => $company,
            'routingRules' => $routingRules,
            'pipelineTriggers' => $pipelineTriggers,
            'matches' => $matches,
            'logs' => $logs,
            'teamMembers' => $teamMembers,
            'categories' => $categories,
            'triggerOptions' => PipelineAutomation::TRIGGERS,
            'actionOptions' => PipelineAutomation::ACTIONS
        ], 'layouts/app');
    }

    /**
     * Show form to create a lead routing rule
     */
    public function createRule(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $teamMembers = Database::fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email
             FROM users u
             INNER JOIN company_users cu ON cu.user_id = u.id
             WHERE cu.company_id = ?
             ORDER BY u.first_name ASC",
            [$companyId]
        );

        $categories = Database::fetchAll("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name ASC");

        $this->render('automation/create_rule', [
            'title' => 'New Lead Routing Rule | ' . __('app_name'),
            'company' => $company,
            'teamMembers' => $teamMembers,
            'categories' => $categories
        ], 'layouts/app');
    }

    /**
     * Store new lead routing rule
     */
    public function storeRule(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $ruleName = trim((string)$request->input('rule_name'));

        if (empty($ruleName)) {
            Session::flash('error', 'Rule name is required.');
            $this->redirect('/automation/rules/create');
            return;
        }

        $this->routingModel->createRule([
            'company_id' => $companyId,
            'rule_name' => $ruleName,
            'event_trigger' => $request->input('event_trigger', 'new_rfq'),
            'country_code' => $request->input('country_code'),
            'category_id' => $request->input('category_id'),
            'min_value' => (float)$request->input('min_value', 0.0),
            'assigned_user_id' => $request->input('assigned_user_id'),
            'priority' => max(1, (int)$request->input('priority', 1)),
            'status' => 'active'
        ]);

        Session::flash('success', "Lead routing rule '{$ruleName}' configured and activated.");
        $this->redirect('/automation');
    }

    /**
     * Toggle status of routing rule
     */
    public function toggleRule(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $current = Database::fetchOne(
            "SELECT status FROM lead_routing_rules WHERE id = ? AND company_id = ?",
            [(int)$id, $companyId]
        );

        if ($current) {
            $newStatus = ($current['status'] === 'active') ? 'paused' : 'active';
            $this->routingModel->updateStatus((int)$id, $companyId, $newStatus);
            Session::flash('success', "Rule status updated to {$newStatus}.");
        }

        $this->redirect('/automation');
    }

    /**
     * Delete routing rule
     */
    public function deleteRule(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $this->routingModel->deleteRule((int)$id, $companyId);

        Session::flash('success', 'Routing rule deleted.');
        $this->redirect('/automation');
    }

    /**
     * Store pipeline trigger
     */
    public function storeTrigger(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $title = trim((string)$request->input('title'));
        $triggerEvent = (string)$request->input('trigger_event');
        $actionType = (string)$request->input('action_type');

        if (empty($title) || empty($triggerEvent) || empty($actionType)) {
            Session::flash('error', 'Trigger title, event condition, and action type are required.');
            $this->redirect('/automation');
            return;
        }

        $this->pipelineModel->createTrigger([
            'company_id' => $companyId,
            'title' => $title,
            'trigger_event' => $triggerEvent,
            'action_type' => $actionType,
            'status' => 'active'
        ]);

        Session::flash('success', "Pipeline automation trigger '{$title}' registered successfully.");
        $this->redirect('/automation');
    }

    /**
     * Toggle trigger status
     */
    public function toggleTrigger(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $this->pipelineModel->toggleStatus((int)$id, $companyId);

        Session::flash('success', 'Pipeline automation trigger updated.');
        $this->redirect('/automation');
    }

    /**
     * Delete trigger
     */
    public function deleteTrigger(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $this->pipelineModel->deleteTrigger((int)$id, $companyId);

        Session::flash('success', 'Pipeline automation trigger removed.');
        $this->redirect('/automation');
    }

    /**
     * Run scan and refresh Match Radar
     */
    public function scanMatches(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $count = $this->matchEngine->scanAndIndexMatches($companyId);

        Session::flash('success', "Match Radar scan complete. Analyzed {$count} open trade requests for factory compatibility.");
        $this->redirect('/automation');
    }

    /**
     * Trigger manual execution cycle for automations
     */
    public function runCycle(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $results = $this->pipelineModel->runAutomations($companyId);

        $count = count($results);
        Session::flash('success', "Automation cycle executed. {$count} automated task/notification triggers processed.");
        $this->redirect('/automation');
    }
}
