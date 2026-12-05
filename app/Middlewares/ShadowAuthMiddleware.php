<?php

declare(strict_types=1);

namespace App\Middlewares;

use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\ShadowAuth;

class ShadowAuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!ShadowAuth::check()) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Unauthorized'], 401);
                return null;
            }
            Response::redirect(url('/shadow-admin/login'));
            return null;
        }

        return $next($request);
    }
}
