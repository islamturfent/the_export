<?php

declare(strict_types=1);

// CLI Test Suite for Phase 4: Direct Messaging & Private Tenant CRM Pipeline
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

use App\Models\Conversation;
use App\Models\Message;
use App\Models\CrmCustomer;
use App\Models\CrmDeal;
use App\Models\CrmTask;
use App\Models\CrmActivity;
use Core\Database;

$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition): void {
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
echo "  THE EXPORT - PHASE 4 TEST SUITE\n";
echo "  Direct B2B Messaging & Private Multi-tenant CRM Pipeline\n";
echo "====================================================================\n\n";

try {
    $pdo = Database::getConnection();

    // Setup Test Tenancy Entities
    $anadolu = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'anadolu-global-textile'");
    $nordic = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'nordic-sourcing-gmbh'");
    $kerem = Database::fetchOne("SELECT id FROM users WHERE email = 'supplier@anadoluexport.com'");
    $sophia = Database::fetchOne("SELECT id FROM users WHERE email = 'buyer@globaltrade.de'");

    $anadoluId = (int)$anadolu['id'];
    $nordicId = (int)$nordic['id'];
    $keremId = (int)$kerem['id'];
    $sophiaId = (int)$sophia['id'];

    $convModel = new Conversation();
    $msgModel = new Message();
    $custModel = new CrmCustomer();
    $dealModel = new CrmDeal();
    $taskModel = new CrmTask();
    $actModel = new CrmActivity();

    // -------------------------------------------------------------
    // Test 1: Direct B2B Conversation Creation & Retrieval
    // -------------------------------------------------------------
    echo "1. Direct B2B Conversation Thread Lifecycle:\n";
    $convId = $convModel->findOrCreate(
        $anadoluId,
        $nordicId,
        'direct',
        null,
        'Phase 4 Automated Test Conversation'
    );
    assertTest("Conversation thread established between Anadolu (#{$anadoluId}) and Nordic (#{$nordicId})", $convId > 0);

    $thread = $convModel->getThread($convId, $anadoluId);
    assertTest("Thread details correctly identifies counterpart company name as '{$thread['counterpart_name']}'", !empty($thread) && (int)$thread['counterpart_company_id'] === $nordicId);

    // -------------------------------------------------------------
    // Test 2: Message Dispatch, Read Status & Unread Badges
    // -------------------------------------------------------------
    echo "\n2. Message Dispatch & Read Tracking:\n";
    $msgId = $msgModel->send(
        $convId,
        $anadoluId,
        $keremId,
        "Automated Test: Express quotation terms sent for review.",
        "https://theexport.local/docs/lab_dips.pdf"
    );
    assertTest("Message dispatched successfully with attachment URL (ID: {$msgId})", $msgId > 0);

    // From Nordic's perspective, they should have unread messages
    $unreadForNordic = $convModel->getUnreadCount($nordicId);
    assertTest("Nordic Sourcing has unread messages count > 0 (found: {$unreadForNordic})", $unreadForNordic > 0);

    // Nordic reads the thread
    $msgModel->markAsRead($convId, $nordicId);
    $unreadAfterRead = $convModel->getUnreadCount($nordicId);
    assertTest("Nordic Sourcing unread messages decremented to 0 after reading thread", $unreadAfterRead === 0);

    // -------------------------------------------------------------
    // Test 3: Multi-tenant CRM Customer Isolation
    // -------------------------------------------------------------
    echo "\n3. Strict Multi-Tenant CRM Customer Pool Isolation:\n";
    $testCustomerName = 'Test Foreign Buyer AG - ' . time();
    $custId = $custModel->create([
        'company_id' => $anadoluId,
        'target_company_id' => $nordicId,
        'customer_name' => $testCustomerName,
        'contact_person' => 'Markus Weber',
        'email' => 'markus@weber-trade.demo',
        'country_code' => 'CH',
        'city' => 'Zurich',
        'assigned_user_id' => $keremId,
        'status' => 'prospect'
    ]);
    assertTest("Anadolu created private customer '{$testCustomerName}' (ID: {$custId})", $custId > 0);

    // Tenant check: Anadolu can see it
    $anadoluCustomer = $custModel->findById($custId, $anadoluId);
    assertTest("Anadolu tenant successfully accesses its own customer record", !empty($anadoluCustomer));

    // Tenant isolation check: Nordic cannot see Anadolu's private customer
    $nordicAccessCheck = $custModel->findById($custId, $nordicId);
    assertTest("Nordic tenant CANNOT view or access Anadolu's private customer (Strict isolation confirmed)", empty($nordicAccessCheck));

    // -------------------------------------------------------------
    // Test 4: 8-Stage Sales Pipeline & Deal Stage Transitions
    // -------------------------------------------------------------
    echo "\n4. 8-Stage Sales Pipeline & Opportunity Management:\n";
    $dealId = $dealModel->create([
        'company_id' => $anadoluId,
        'customer_id' => $custId,
        'assigned_user_id' => $keremId,
        'title' => 'Zurich Organic Yarns Order',
        'value' => 75000.00,
        'currency' => 'USD',
        'stage' => 'interested',
        'expected_close_date' => date('Y-m-d', time() + 30 * 86400),
        'win_probability' => 40
    ]);
    assertTest("CRM Deal opportunity created in 'interested' stage (ID: {$dealId})", $dealId > 0);

    $pipeline = $dealModel->getPipelineByStages($anadoluId);
    assertTest("Pipeline returns all 8 standard stages", count($pipeline) === 8 && isset($pipeline['interested']));
    assertTest("Interested stage contains the newly created deal ($75,000)", $pipeline['interested']['total_value'] >= 75000.00);

    // Advance deal from 'interested' -> 'negotiation' -> 'won'
    $dealModel->updateStage($dealId, $anadoluId, 'won');
    $updatedDeal = $dealModel->findById($dealId, $anadoluId);
    assertTest("Deal stage successfully transitioned to 'won' status", $updatedDeal['stage'] === 'won');

    // -------------------------------------------------------------
    // Test 5: CRM Follow-up Tasks & Reminders
    // -------------------------------------------------------------
    echo "\n5. CRM Tasks & Follow-up Reminders:\n";
    $taskId = $taskModel->create([
        'company_id' => $anadoluId,
        'deal_id' => $dealId,
        'customer_id' => $custId,
        'assigned_user_id' => $keremId,
        'title' => 'Send final proforma invoice for Zurich contract',
        'due_date' => date('Y-m-d H:i:s', time() + 86400)
    ]);
    assertTest("Follow-up task created with due date (ID: {$taskId})", $taskId > 0);

    // Toggle completed
    $toggled = $taskModel->toggleCompleted($taskId, $anadoluId);
    assertTest("Task completion toggled successfully", $toggled === true);

    $tasks = $taskModel->getByCustomer($custId, $anadoluId);
    assertTest("Task retrieved on customer profile with completed status = 1", !empty($tasks) && (int)$tasks[0]['is_completed'] === 1);

    // -------------------------------------------------------------
    // Test 6: CRM Interaction Activities (Call, Meeting, Note)
    // -------------------------------------------------------------
    echo "\n6. CRM Interaction Activity History Log:\n";
    $actId = $actModel->create([
        'company_id' => $anadoluId,
        'customer_id' => $custId,
        'deal_id' => $dealId,
        'user_id' => $keremId,
        'activity_type' => 'meeting',
        'summary' => 'Zurich Buyer Commercial Alignment Meeting',
        'details' => 'Customer confirmed 75,000 USD volume and signed off on delivery lead time.'
    ]);
    assertTest("Customer meeting activity logged (ID: {$actId})", $actId > 0);

    // -------------------------------------------------------------
    // Test 7: Controller Invocations (No Return Type Errors)
    // -------------------------------------------------------------
    echo "\n7. Controller Invocation & View Rendering (TypeError Prevention):\n";
    \Core\Session::start();
    \Core\Auth::login($keremId);
    \Core\Auth::switchCompany($anadoluId);
    
    $msgController = new \App\Controllers\MessageController();
    ob_start();
    $msgController->index(new \Core\Request());
    $msgHtml = ob_get_clean();
    assertTest("MessageController::index executes cleanly returning void and outputting HTML (" . strlen($msgHtml) . " bytes)", strlen($msgHtml) > 0 && str_contains($msgHtml, 'Commercial Messages'));

    $crmController = new \App\Controllers\CrmController();
    ob_start();
    $crmController->pipeline(new \Core\Request());
    $crmHtml = ob_get_clean();
    assertTest("CrmController::pipeline executes cleanly returning void and outputting HTML (" . strlen($crmHtml) . " bytes)", strlen($crmHtml) > 0 && str_contains($crmHtml, 'Pipeline'));

    // Test Router dispatch parameter order (Request $request, string|int $id)
    $_POST['stage'] = 'negotiation';
    $stageRequest = new \Core\Request();
    ob_start();
    $crmController->updateDealStage($stageRequest, (string)$dealId);
    ob_end_clean();
    $updatedDeal = $dealModel->findById($dealId, $anadoluId);
    assertTest("CrmController::updateDealStage accepts (Request, id) correctly from Router without TypeError (stage: {$updatedDeal['stage']})", $updatedDeal['stage'] === 'negotiation');

} catch (\Throwable $e) {
    echo "\n[EXCEPTION] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n--------------------------------------------------------------------\n";
echo "Phase 4 Test Results: Passed: {$passed}, Failed: {$failed}\n";
echo "--------------------------------------------------------------------\n";

if ($failed === 0) {
    echo ">>> ALL PHASE 4 TESTS COMPLETED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME PHASE 4 TESTS FAILED! <<<\n";
    exit(1);
}
