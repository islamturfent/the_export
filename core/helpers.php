<?php

declare(strict_types=1);

/**
 * THE EXPORT - Global Helper Functions
 */

use Core\I18n;
use Core\Session;
use Core\ShadowConfig;

if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        return I18n::trans($key, $replace);
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $config = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($config['base_url'], '/');
        $path = '/' . ltrim($path, '/');
        return $baseUrl . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('media_url')) {
    function media_url(?string $path): string
    {
        if (empty($path)) {
            return '';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }
        return url(ltrim($path, '/'));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('module_enabled')) {
    function module_enabled(string $moduleKey): bool
    {
        return ShadowConfig::isModuleEnabled($moduleKey);
    }
}

if (!function_exists('footer_credit_enabled')) {
    function footer_credit_enabled(): bool
    {
        return ShadowConfig::isFooterCreditEnabled();
    }
}

if (!function_exists('footer_credit_text')) {
    function footer_credit_text(): string
    {
        return ShadowConfig::getFooterCreditText();
    }
}
