<?php

declare(strict_types=1);

namespace Core;

/**
 * Isolated Shadow Admin Authentication Engine.
 * Zero database footprint: never queries or writes to users, audit_logs, or rate_limits tables.
 */
class ShadowAuth
{
    private const SESSION_ACTIVE = '_sys_shadow_active';
    private const SESSION_USER = '_sys_shadow_user';
    private const SESSION_LOGIN_AT = '_sys_shadow_login_at';
    private const SESSION_ATTEMPTS = '_sys_shadow_attempts';
    private const SESSION_LOCK_UNTIL = '_sys_shadow_lock_until';

    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300; // 5 minutes

    public static function check(): bool
    {
        Session::start();
        return Session::get(self::SESSION_ACTIVE) === true && !empty(Session::get(self::SESSION_USER));
    }

    public static function username(): ?string
    {
        if (!self::check()) {
            return null;
        }
        return (string)Session::get(self::SESSION_USER);
    }

    public static function isLockedOut(): bool
    {
        Session::start();
        $lockUntil = (int)Session::get(self::SESSION_LOCK_UNTIL, 0);
        if ($lockUntil > time()) {
            return true;
        }
        if ($lockUntil > 0 && $lockUntil <= time()) {
            Session::remove(self::SESSION_LOCK_UNTIL);
            Session::remove(self::SESSION_ATTEMPTS);
        }
        return false;
    }

    public static function lockoutRemainingSeconds(): int
    {
        Session::start();
        $lockUntil = (int)Session::get(self::SESSION_LOCK_UNTIL, 0);
        return max(0, $lockUntil - time());
    }

    public static function attempt(string $username, string $password): bool
    {
        Session::start();

        if (self::isLockedOut()) {
            return false;
        }

        $creds = ShadowConfig::getAuthCredentials();
        $expectedUser = strtolower(trim($creds['username']));
        $givenUser = strtolower(trim($username));
        $expectedHash = $creds['password_hash'];

        $userMatch = hash_equals($expectedUser, $givenUser);
        $passMatch = $expectedHash !== '' && password_verify($password, $expectedHash);

        if ($userMatch && $passMatch) {
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent() && php_sapi_name() !== 'cli') {
                @session_regenerate_id(true);
            }
            Session::remove(self::SESSION_ATTEMPTS);
            Session::remove(self::SESSION_LOCK_UNTIL);
            Session::set(self::SESSION_ACTIVE, true);
            Session::set(self::SESSION_USER, $creds['username']);
            Session::set(self::SESSION_LOGIN_AT, time());
            return true;
        }

        $attempts = (int)Session::get(self::SESSION_ATTEMPTS, 0) + 1;
        Session::set(self::SESSION_ATTEMPTS, $attempts);
        if ($attempts >= self::MAX_ATTEMPTS) {
            Session::set(self::SESSION_LOCK_UNTIL, time() + self::LOCKOUT_SECONDS);
        }

        return false;
    }

    public static function logout(): void
    {
        Session::start();
        Session::remove(self::SESSION_ACTIVE);
        Session::remove(self::SESSION_USER);
        Session::remove(self::SESSION_LOGIN_AT);
    }
}
