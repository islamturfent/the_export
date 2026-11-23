<?php

declare(strict_types=1);

namespace Core;

class Auth
{
    private static ?array $user = null;
    private static ?array $company = null;
    private static ?array $membership = null;

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    public static function id(): ?int
    {
        return Session::get('user_id');
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        if (self::$user === null) {
            $userId = self::id();
            self::$user = Database::fetchOne(
                "SELECT id, first_name, last_name, email, phone, avatar_url, status FROM users WHERE id = ? AND status = 'active'",
                [$userId]
            );

            if (!self::$user) {
                self::logout();
                return null;
            }
        }

        return self::$user;
    }

    public static function company(): ?array
    {
        if (!self::check()) {
            return null;
        }

        if (self::$company === null) {
            $activeCompanyId = Session::get('active_company_id');

            if ($activeCompanyId) {
                // Verify user still belongs to this company
                $membership = Database::fetchOne(
                    "SELECT cu.*, c.name, c.slug, c.company_type, c.country_code, c.city, c.verification_status, c.verification_badge
                     FROM company_users cu
                     INNER JOIN companies c ON c.id = cu.company_id
                     WHERE cu.user_id = ? AND cu.company_id = ? AND cu.status = 'active' AND c.status = 'active'",
                    [self::id(), $activeCompanyId]
                );

                if ($membership) {
                    self::$membership = $membership;
                    self::$company = [
                        'id' => (int)$membership['company_id'],
                        'name' => $membership['name'],
                        'slug' => $membership['slug'],
                        'company_type' => $membership['company_type'],
                        'country_code' => $membership['country_code'],
                        'city' => $membership['city'],
                        'verification_status' => $membership['verification_status'],
                        'verification_badge' => $membership['verification_badge'],
                    ];
                }
            }

            // Fallback: pick the user's primary or first active company
            if (self::$company === null) {
                $primary = Database::fetchOne(
                    "SELECT cu.*, c.name, c.slug, c.company_type, c.country_code, c.city, c.verification_status, c.verification_badge
                     FROM company_users cu
                     INNER JOIN companies c ON c.id = cu.company_id
                     WHERE cu.user_id = ? AND cu.status = 'active' AND c.status = 'active'
                     ORDER BY cu.is_primary DESC, cu.id ASC LIMIT 1",
                    [self::id()]
                );

                if ($primary) {
                    self::$membership = $primary;
                    self::$company = [
                        'id' => (int)$primary['company_id'],
                        'name' => $primary['name'],
                        'slug' => $primary['slug'],
                        'company_type' => $primary['company_type'],
                        'country_code' => $primary['country_code'],
                        'city' => $primary['city'],
                        'verification_status' => $primary['verification_status'],
                        'verification_badge' => $primary['verification_badge'],
                    ];
                    Session::set('active_company_id', self::$company['id']);
                }
            }
        }

        return self::$company;
    }

    public static function companyId(): ?int
    {
        $comp = self::company();
        return $comp ? (int)$comp['id'] : null;
    }

    public static function membership(): ?array
    {
        self::company(); // ensures membership is loaded
        return self::$membership;
    }

    public static function role(): ?string
    {
        $mem = self::membership();
        return $mem['role'] ?? null;
    }

    public static function hasRole(string|array $roles): bool
    {
        $currentRole = self::role();
        if (!$currentRole) {
            return false;
        }

        if (is_array($roles)) {
            return in_array($currentRole, $roles, true);
        }

        return $currentRole === $roles;
    }

    public static function isOwner(): bool
    {
        return self::role() === 'owner';
    }

    public static function isAdmin(): bool
    {
        return in_array(self::role(), ['owner', 'admin'], true);
    }

    public static function userCompanies(): array
    {
        if (!self::check()) {
            return [];
        }

        return Database::fetchAll(
            "SELECT c.id, c.name, c.slug, c.company_type, c.verification_status, cu.role, cu.is_primary
             FROM company_users cu
             INNER JOIN companies c ON c.id = cu.company_id
             WHERE cu.user_id = ? AND cu.status = 'active' AND c.status = 'active'
             ORDER BY cu.is_primary DESC, c.name ASC",
            [self::id()]
        );
    }

    public static function switchCompany(int $companyId): bool
    {
        if (!self::check()) {
            return false;
        }

        $belongs = Database::fetchOne(
            "SELECT id FROM company_users WHERE user_id = ? AND company_id = ? AND status = 'active'",
            [self::id(), $companyId]
        );

        if (!$belongs) {
            return false;
        }

        Session::set('active_company_id', $companyId);
        self::$company = null;
        self::$membership = null;
        return true;
    }

    public static function login(int $userId): void
    {
        Session::start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        Session::set('user_id', $userId);

        Database::query("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$userId]);

        self::$user = null;
        self::$company = null;
        self::$membership = null;

        // Set initial active company
        self::company();
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$company = null;
        self::$membership = null;
    }
}
