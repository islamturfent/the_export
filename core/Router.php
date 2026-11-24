<?php

declare(strict_types=1);

namespace Core;

class Router
{
    private array $routes = [];
    private array $globalMiddlewares = [];

    public function use(string $middlewareClass): void
    {
        $this->globalMiddlewares[] = $middlewareClass;
    }

    public function get(string $path, array|callable $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, array|callable $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    private function addRoute(string $method, string $path, array|callable $handler, array $middlewares): void
    {
        $path = '/' . trim($path, '/');
        // Convert route parameters e.g. {id} to named regex (?P<id>[^/]+)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        $regex = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'regex' => $regex,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(Request $request): mixed
    {
        $requestMethod = $request->getMethod();
        $requestUri = $request->getUri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            if (preg_match($route['regex'], $requestUri, $matches)) {
                // Extract named parameter arguments
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Build middleware chain
                $handler = function (Request $req) use ($route, $params) {
                    if (is_callable($route['handler'])) {
                        return call_user_func_array($route['handler'], [$req, ...array_values($params)]);
                    }

                    if (is_array($route['handler'])) {
                        [$controllerClass, $action] = $route['handler'];
                        $controller = new $controllerClass();
                        return call_user_func_array([$controller, $action], [$req, ...array_values($params)]);
                    }

                    throw new \RuntimeException('Invalid route handler');
                };

                // Wrap in middlewares (global first, then route-specific)
                $allMiddlewares = array_merge($this->globalMiddlewares, $route['middlewares']);
                $pipeline = array_reduce(
                    array_reverse($allMiddlewares),
                    function ($next, $middlewareClass) {
                        return function (Request $req) use ($next, $middlewareClass) {
                            $middleware = new $middlewareClass();
                            return $middleware->handle($req, $next);
                        };
                    },
                    $handler
                );

                return $pipeline($request);
            }
        }

        // Not Found
        if (!headers_sent()) {
            http_response_code(404);
        }
        if ($request->isAjax()) {
            Response::json(['error' => 'Route not found'], 404);
            return null;
        }

        View::render('errors/404', [
            'title' => '404 - Page Not Found',
            'requestedUri' => $requestUri,
        ], 'layouts/main');

        if (php_sapi_name() !== 'cli') {
            exit;
        }
        return null;
    }
}
