<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class MobileToken
{
    /**
     * Generate and issue a new bearer token for mobile app session
     */
    public function generateToken(int $userId, int $companyId, ?string $deviceUuid = null, string $name = 'Flutter Mobile Session', int $validDays = 90): string
    {
        $token = 'mob_' . bin2hex(random_bytes(24));
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$validDays} days"));

        Database::insert('mobile_auth_tokens', [
            'user_id' => $userId,
            'company_id' => $companyId,
            'token' => $token,
            'name' => $name,
            'device_uuid' => $deviceUuid,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return $token;
    }

    /**
     * Authenticate bearer token and return user & company payload
     */
    public function authenticate(string $bearerToken): ?array
    {
        $cleanToken = trim(str_replace('Bearer ', '', $bearerToken));
        if (empty($cleanToken)) {
            return null;
        }

        $row = Database::fetchOne("
            SELECT mat.*, u.first_name, u.last_name, u.email, u.status as user_status,
                   c.name as company_name, c.slug as company_slug, c.country_code, c.company_type, c.status as company_status
            FROM mobile_auth_tokens mat
            INNER JOIN users u ON u.id = mat.user_id
            INNER JOIN companies c ON c.id = mat.company_id
            WHERE mat.token = ? AND (mat.expires_at IS NULL OR mat.expires_at > NOW())
        ", [$cleanToken]);

        if (!$row) {
            return null;
        }

        // Update last_used_at asynchronously
        Database::execute("UPDATE mobile_auth_tokens SET last_used_at = NOW() WHERE id = ?", [(int)$row['id']]);

        return $row;
    }

    /**
     * Register or update mobile push notification device
     */
    public function registerDevice(
        int $userId,
        int $companyId,
        string $deviceUuid,
        string $platform = 'android',
        ?string $pushToken = null,
        ?string $deviceModel = null,
        ?string $appVersion = '1.0.0'
    ): int {
        $platform = in_array(strtolower($platform), ['ios', 'android', 'web']) ? strtolower($platform) : 'android';

        $existing = Database::fetchOne("SELECT id FROM mobile_device_tokens WHERE device_uuid = ?", [$deviceUuid]);
        if ($existing) {
            Database::execute("
                UPDATE mobile_device_tokens 
                SET user_id = ?, company_id = ?, platform = ?, push_token = ?, device_model = ?, app_version = ?, is_active = 1, last_active_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ", [$userId, $companyId, $platform, $pushToken, $deviceModel, $appVersion, (int)$existing['id']]);
            return (int)$existing['id'];
        }

        return Database::insert('mobile_device_tokens', [
            'user_id' => $userId,
            'company_id' => $companyId,
            'device_uuid' => $deviceUuid,
            'platform' => $platform,
            'push_token' => $pushToken,
            'device_model' => $deviceModel,
            'app_version' => $appVersion,
            'is_active' => 1,
            'last_active_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Revoke mobile session token
     */
    public function revokeToken(string $bearerToken): bool
    {
        $cleanToken = trim(str_replace('Bearer ', '', $bearerToken));
        Database::execute("DELETE FROM mobile_auth_tokens WHERE token = ?", [$cleanToken]);
        return true;
    }
}
