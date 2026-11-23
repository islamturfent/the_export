<?php

declare(strict_types=1);

namespace App\Middlewares;

use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\Session;

class CsrfMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): mixed
    {
        if ($request->isPost()) {
            $token = $request->input('_csrf') ?? ($request->all()['_csrf'] ?? null);
            if (!Session::verifyCsrf($token)) {
                if ($request->isAjax()) {
                    Response::json(['error' => 'Invalid or expired CSRF token.'], 403);
                }
                Session::flash('error', 'Security check failed (CSRF token expired). Please try again.');
                Response::redirect($request->getUri());
            }
        }

        return $next($request);
    }
}
