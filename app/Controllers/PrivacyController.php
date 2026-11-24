<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Database;
use Core\Auth;
use Core\Session;

class PrivacyController extends Controller
{
    /**
     * GDPR / KVKK Data Portability: Export all user and tenant data in JSON
     */
    public function exportData(Request $request): void
    {
        $user = Auth::user();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $userId = (int)$user['id'];
        $companyId = (int)Auth::companyId();
        $ip = $request->getClientIp();

        // 1. Gather User Profile
        $profile = Database::fetchOne("
            SELECT id, email, first_name, last_name, phone, status, created_at, updated_at
            FROM users WHERE id = ?
        ", [$userId]);

        // 2. Gather Company Workspaces
        $companies = Database::fetchAll("
            SELECT c.id, c.name, c.slug, c.country_code, c.city, cu.role, cu.created_at as joined_at
            FROM company_users cu
            INNER JOIN companies c ON c.id = cu.company_id
            WHERE cu.user_id = ?
        ", [$userId]);

        // 3. Gather Quotations submitted by user
        $quotations = Database::fetchAll("
            SELECT id, rfq_id, unit_price, total_price, currency, status, created_at
            FROM quotations WHERE supplier_user_id = ?
        ", [$userId]);

        // 4. Gather Inquiries & Orders
        $orders = Database::fetchAll("
            SELECT id, order_number, total_amount, currency, status, created_at
            FROM orders WHERE created_by = ?
        ", [$userId]);

        $exportData = [
            'platform' => 'THE EXPORT B2B',
            'export_type' => 'GDPR Article 20 / KVKK Personal Data Export',
            'exported_at' => date('Y-m-d H:i:s'),
            'user_profile' => $profile,
            'associated_companies' => $companies,
            'submitted_quotations' => $quotations,
            'created_orders' => $orders
        ];

        // Log GDPR request
        Database::insert('gdpr_requests', [
            'user_id' => $userId,
            'company_id' => $companyId,
            'request_type' => 'export_data',
            'status' => 'completed',
            'payload' => json_encode(['fields_exported' => array_keys($exportData)]),
            'ip_address' => $ip,
            'created_at' => date('Y-m-d H:i:s'),
            'completed_at' => date('Y-m-d H:i:s')
        ]);

        $jsonString = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="gdpr-data-export-' . $userId . '-' . date('Y-m-d') . '.json"');
        }

        echo $jsonString;
        if (php_sapi_name() !== 'cli') {
            exit;
        }
    }

    /**
     * GDPR / KVKK Right to be Forgotten: Anonymize user personal data
     */
    public function deleteAccount(Request $request): void
    {
        $user = Auth::user();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $userId = (int)$user['id'];
        $companyId = (int)Auth::companyId();
        $ip = $request->getClientIp();

        // Anonymize personal identifiable information (PII)
        $anonymizedEmail = 'deleted_' . $userId . '_' . time() . '@anonymized.theexport.local';
        Database::execute("
            UPDATE users 
            SET email = ?, first_name = 'Deleted', last_name = 'User', phone = NULL, status = 'suspended', updated_at = NOW()
            WHERE id = ?
        ", [$anonymizedEmail, $userId]);

        // Revoke active mobile bearer tokens
        Database::execute("DELETE FROM mobile_auth_tokens WHERE user_id = ?", [$userId]);

        // Record GDPR compliance request
        Database::insert('gdpr_requests', [
            'user_id' => $userId,
            'company_id' => $companyId,
            'request_type' => 'erasure_request',
            'status' => 'completed',
            'payload' => json_encode(['anonymized_email' => $anonymizedEmail]),
            'ip_address' => $ip,
            'created_at' => date('Y-m-d H:i:s'),
            'completed_at' => date('Y-m-d H:i:s')
        ]);

        // Clear active session
        Session::destroy();

        if ($request->isAjax()) {
            $this->json(['success' => true, 'message' => 'Account successfully erased in accordance with GDPR']);
            return;
        }

        $this->redirect('/');
    }

    /**
     * Store Cookie consent preferences
     */
    public function cookieConsent(Request $request): void
    {
        $analyticsConsent = (bool)$request->input('analytics', true);
        $marketingConsent = (bool)$request->input('marketing', false);

        $_SESSION['cookie_consent'] = [
            'essential' => true,
            'analytics' => $analyticsConsent,
            'marketing' => $marketingConsent,
            'consented_at' => date('Y-m-d H:i:s')
        ];

        $this->json([
            'success' => true,
            'message' => 'Privacy and cookie preferences saved'
        ]);
    }
}
