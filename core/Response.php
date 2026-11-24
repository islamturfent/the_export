<?php

declare(strict_types=1);

namespace Core;

class Response
{
    public static function json(array $data, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (php_sapi_name() !== 'cli') {
            exit;
        }
    }

    public static function redirect(string $path, int $status = 302): void
    {
        $appConfig = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($appConfig['base_url'], '/');

        // Check if path is absolute URL or relative route
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $url = $path;
        } elseif ($baseUrl !== '' && (str_starts_with($path, $baseUrl . '/') || $path === $baseUrl)) {
            $url = $path;
        } else {
            $path = '/' . ltrim($path, '/');
            $url = $baseUrl . $path;
        }

        if (!headers_sent()) {
            http_response_code($status);
            header("Location: {$url}");
        }
        if (php_sapi_name() !== 'cli') {
            exit;
        }
    }
}
