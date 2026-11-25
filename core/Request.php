<?php

declare(strict_types=1);

namespace Core;

class Request
{
    private array $get;
    private array $post;
    private array $server;
    private array $json;
    private string $uri;
    private string $method;

    public function __construct(array $post = [], array $get = [], array $server = [])
    {
        $this->post = !empty($post) ? $post : $_POST;
        $this->get = !empty($get) ? $get : $_GET;
        $this->server = !empty($server) ? $server : $_SERVER;

        $rawBody = file_get_contents('php://input');
        $decoded = json_decode($rawBody, true);
        $this->json = is_array($decoded) ? $decoded : [];

        $requestUri = parse_url($this->server['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $appConfig = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($appConfig['base_url'], '/');

        // Strip subfolder baseUrl from uri if present
        if ($baseUrl !== '' && str_starts_with($requestUri, $baseUrl)) {
            $requestUri = substr($requestUri, strlen($baseUrl));
        }

        $this->uri = '/' . trim($requestUri, '/');
        $this->method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function header(string $key, ?string $default = null): ?string
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        if (isset($this->server[$normalized])) {
            return (string)$this->server[$normalized];
        }
        if (isset($this->server[$key])) {
            return (string)$this->server[$key];
        }
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $hKey => $val) {
                if (strcasecmp($hKey, $key) === 0) {
                    return (string)$val;
                }
            }
        }
        return $default;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    public function query(string $key, mixed $default = null): mixed
    {
        if (isset($this->get[$key])) {
            return is_string($this->get[$key]) ? trim($this->get[$key]) : $this->get[$key];
        }
        return $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (isset($this->post[$key])) {
            return is_string($this->post[$key]) ? trim($this->post[$key]) : $this->post[$key];
        }
        if (isset($this->get[$key])) {
            return is_string($this->get[$key]) ? trim($this->get[$key]) : $this->get[$key];
        }
        if (isset($this->json[$key])) {
            return $this->json[$key];
        }
        return $default;
    }

    public function file(string $key): mixed
    {
        return $_FILES[$key] ?? null;
    }

    public function all(): array
    {
        return array_merge($this->get, $this->post, $this->json);
    }

    public function getClientIp(): string
    {
        return $this->server['HTTP_X_FORWARDED_FOR'] ?? $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function getUserAgent(): string
    {
        return substr($this->server['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
    }

    public function isAjax(): bool
    {
        return (!empty($this->server['HTTP_X_REQUESTED_WITH']) &&
            strtolower($this->server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
            str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json');
    }
}
