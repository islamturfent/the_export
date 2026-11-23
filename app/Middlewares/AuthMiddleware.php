<?php

declare(strict_types=1);

namespace App\Middlewares;

use Core\Auth;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\Session;

class AuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!Auth::check()) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Unauthenticated'], 401);
            }
            Session::flash('error', __('login_invalid'));
            Response::redirect('/login');
        }

        return $next($request);
    }
}
