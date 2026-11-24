<?php

declare(strict_types=1);

/**
 * THE EXPORT - PHASE 10 INTEGRATION TEST SUITE
 * Autonomous B2B Workflows, Automated Lead Matching & Pipeline Automations
 */

require_once __DIR__ . '/core/helpers.php';

// Autoloader
spl_autoload_register(function (string $class) {
    $prefixes = [
        'Core\\' => __DIR__ . '/core/',
        'App\\'  => __DIR__ . '/app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

use Core\Database;
use Core\Request;
use Core\Auth;
use Core\Session;
use App\Models\LeadRoutingRule;
use App\Models\PipelineAutomation;
use App\Models\MatchEngine;
use App\Controllers\AutomationController;

$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$description}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$description}\n";
        $failed++;
    }
}

echo "====================================================================\n";
echo "  THE EXPORT - PHASE 10 TEST SUITE\n";
echo "  Autonomous B2B Workflows, Automated Lead Matching & Radar\n";
echo "====================================================================\n\n";

try {
    Session::start();

    // Authenticate as Kerem Demirel (Anadolu Global Textile #1)
    $anadolu = Database::fetchOne("SELECT id, name FROM companies WHERE id = 1");
    $nordic = Database::fetchOne("SELECT id, name FROM companies WHERE id = 2");
    $user = Database::fetchOne("SELECT id, email FROM users WHERE email = 'supplier@anadoluexport.com'");
    if (!$user) {
        $user = Database::fetchOne("SELECT id, email FROM users LIMIT 1");
    }

    $supplierId = (int)$anadolu['id'];
    $buyerId = (int)$nordic['id'];
    $userId = (int)$user['id'];

    Auth::login($userId);
    Auth::switchCompany($supplierId);

    echo "Supplier: #{$supplierId} - {$anadolu['name']}\n";
    echo "Buyer: #{$buyerId} - {$nordic['name']}\n\n";

    $routingModel = new LeadRoutingRule();
    $pipelineModel = new PipelineAutomation();
    $matchEngine = new MatchEngine();

    // -------------------------------------------------------------------------
    // TEST 1: Lead Routing Rules Engine & Territory Assignment
    // -------------------------------------------------------------------------
    echo "--- 1. Testing Lead Routing Rules Engine ---\n";

    $ruleId = $routingModel->createRule([
        'company_id' => $supplierId,
        'rule_name' => 'German & EU High-Volume Leads Routing',
        'event_trigger' => 'new_rfq',
        'country_code' => 'DE',
        'category_id' => null,
        'min_value' => 20000.00,
        'assigned_user_id' => $userId,
        'priority' => 1,
        'status' => 'active'
    ]);

    assertTest("Lead routing rule created successfully (ID: #{$ruleId})", $ruleId > 0);

    $rules = $routingModel->getByCompany($supplierId);
    assertTest("Company routing rules list contains created rule", count($rules) > 0);

    // Test Rule Matching: DE inquiry with $35,000 value
    $matchingRule = $routingModel->findMatchingRule($supplierId, [
        'country_code' => 'DE',
        'value' => 35000.00,
        'event_trigger' => 'new_rfq'
    ]);
    assertTest("findMatchingRule matches rule for DE lead with $35,000 volume", !empty($matchingRule) && (int)$matchingRule['id'] === $ruleId);

    // Test Rule Routing & Logging
    $routeResult = $routingModel->routeLead($supplierId, [
        'country_code' => 'DE',
        'value' => 45000.00,
        'reference_id' => 999
    ], 'new_rfq');
    assertTest("routeLead successfully auto-assigned lead to designated user", !empty($routeResult) && (int)$routeResult['assigned_user_id'] === $userId);

    // Test Non-matching lead: JP inquiry with $10,000 value (fails min value and country)
    $nonMatch = $routingModel->findMatchingRule($supplierId, [
        'country_code' => 'JP',
        'value' => 10000.00,
        'event_trigger' => 'new_rfq'
    ]);
    assertTest("Non-matching lead skips rule correctly", $nonMatch === null);

    // Test Rule Status Toggle
    $routingModel->updateStatus($ruleId, $supplierId, 'paused');
    $pausedRule = Database::fetchOne("SELECT status FROM lead_routing_rules WHERE id = ?", [$ruleId]);
    assertTest("Rule status toggled to 'paused'", $pausedRule['status'] === 'paused');

    $routingModel->updateStatus($ruleId, $supplierId, 'active');

    // -------------------------------------------------------------------------
    // TEST 2: Automated RFQ & Factory Match Engine (Match Radar)
    // -------------------------------------------------------------------------
    echo "\n--- 2. Testing Automated RFQ & Factory Match Radar ---\n";

    // Create an open RFQ by Buyer to test scoring
    $testRfqId = (int)Database::insert('rfqs', [
        'company_id' => $buyerId,
        'user_id' => $userId,
        'category_id' => 1, // Textile category
        'title' => 'High-Grade Organic Cotton T-Shirts Export Order',
        'slug' => 'phase10-rfq-organic-tshirts-' . time(),
        'quantity' => 5000.00,
        'quantity_unit' => 'pieces',
        'target_unit_price' => 5.50,
        'currency' => 'USD',
        'incoterm' => 'FOB',
        'destination_country' => 'DE',
        'delivery_deadline' => date('Y-m-d', time() + 60 * 86400),
        'technical_specifications' => '100% Ring Spun Combed Cotton, GOTS Certified, Pre-shrunk.',
        'status' => 'published',
        'expires_at' => date('Y-m-d', time() + 30 * 86400)
    ]);

    assertTest("Test RFQ created for match radar (#{$testRfqId})", $testRfqId > 0);

    // Compute compatibility score
    $matchResult = $matchEngine->calculateMatchScore($supplierId, $testRfqId);
    assertTest("calculateMatchScore returns score between 10 and 100", $matchResult['score'] >= 10 && $matchResult['score'] <= 100);
    assertTest("calculateMatchScore identified compatibility match reasons", !empty($matchResult['reasons']));
    echo "       -> Calculated Match Score: {$matchResult['score']}%\n";
    foreach ($matchResult['reasons'] as $reason) {
        echo "          • {$reason}\n";
    }

    // Index matches
    $indexedCount = $matchEngine->scanAndIndexMatches($supplierId);
    assertTest("scanAndIndexMatches indexed open RFQs into radar (Indexed: {$indexedCount})", $indexedCount > 0);

    // Retrieve Top Matches
    $topMatches = $matchEngine->getTopMatches($supplierId, 5);
    assertTest("getTopMatches returns ranked list of RFQ leads", count($topMatches) > 0);
    assertTest("First match score is >= 50%", (int)$topMatches[0]['match_score'] >= 50);

    // Update match status
    $firstMatchId = (int)$topMatches[0]['id'];
    $matchEngine->updateMatchStatus($firstMatchId, $supplierId, 'reviewed');
    $updatedMatch = Database::fetchOne("SELECT status FROM lead_match_scores WHERE id = ?", [$firstMatchId]);
    assertTest("Match status updated to 'reviewed'", $updatedMatch['status'] === 'reviewed');

    // -------------------------------------------------------------------------
    // TEST 3: Pipeline Follow-up Automation Triggers & Execution Cycle
    // -------------------------------------------------------------------------
    echo "\n--- 3. Testing Pipeline Automation Triggers & Execution ---\n";

    $triggerId = $pipelineModel->createTrigger([
        'company_id' => $supplierId,
        'title' => 'Auto-Remind Buyer for Stale Quotations',
        'trigger_event' => 'quote_unanswered_3d',
        'action_type' => 'create_task',
        'status' => 'active'
    ]);

    assertTest("Pipeline automation trigger created (#{$triggerId})", $triggerId > 0);

    $triggers = $pipelineModel->getByCompany($supplierId);
    assertTest("getByCompany returns registered automation triggers", count($triggers) > 0);

    // Toggle trigger
    $pipelineModel->toggleStatus($triggerId, $supplierId);
    $toggledTrigger = Database::fetchOne("SELECT status FROM pipeline_automations WHERE id = ?", [$triggerId]);
    assertTest("Trigger status toggled to 'paused'", $toggledTrigger['status'] === 'paused');

    $pipelineModel->toggleStatus($triggerId, $supplierId);

    // Run Automations Cycle
    $cycleResults = $pipelineModel->runAutomations($supplierId);
    assertTest("runAutomations executes scan cycle without exceptions", is_array($cycleResults));

    // Verify Automation Logs
    $logs = $pipelineModel->getLogs($supplierId, 10);
    assertTest("getLogs returns automation activity logs", count($logs) > 0);
    assertTest("Latest log has automation_type 'lead_routing' or 'pipeline_trigger'", in_array($logs[0]['automation_type'], ['lead_routing', 'pipeline_trigger']));

    // -------------------------------------------------------------------------
    // TEST 4: AutomationController Invocations & View Rendering
    // -------------------------------------------------------------------------
    echo "\n--- 4. Testing AutomationController Invocations ---\n";
    $controller = new AutomationController();

    // 1. AutomationController::index
    ob_start();
    $controller->index(new Request());
    $indexHtml = ob_get_clean();
    assertTest("AutomationController::index renders successfully", strpos($indexHtml, 'B2B Trade Automations & Workflows') !== false);
    assertTest("Automation Hub includes Match Radar section", strpos($indexHtml, 'Lead Compatibility Match Radar') !== false);
    assertTest("Automation Hub includes Lead Routing section", strpos($indexHtml, 'Automated Lead Routing Rules') !== false);
    assertTest("Automation Hub includes Pipeline Follow-up section", strpos($indexHtml, 'Pipeline Follow-up Triggers') !== false);
    assertTest("Zero mention of 'AI agents' confirmed on Automations page", strpos($indexHtml, 'AI Agent') === false && strpos($indexHtml, 'ai agent') === false);

    // 2. AutomationController::createRule
    ob_start();
    $controller->createRule(new Request());
    $createRuleHtml = ob_get_clean();
    assertTest("AutomationController::createRule renders rule configuration form", strpos($createRuleHtml, 'Configure Lead Routing Rule') !== false);

    // Clean up test RFQ and rule
    $routingModel->deleteRule($ruleId, $supplierId);
    $pipelineModel->deleteTrigger($triggerId, $supplierId);
    Database::execute("DELETE FROM rfqs WHERE id = ?", [$testRfqId]);
    assertTest("Test clean-up executed cleanly", true);

} catch (\Throwable $e) {
    echo "\n[ERROR] Exception: " . $e->getMessage() . "\n";
    echo "  Stack trace: " . $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 10 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed === 0) {
    echo ">>> ALL PHASE 10 TESTS COMPLETED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME PHASE 10 TESTS FAILED! <<<\n";
    exit(1);
}
