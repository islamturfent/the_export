<?php

declare(strict_types=1);

namespace App\Middlewares;

use Core\Auth;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\Session;

class TenantMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): mixed
    {
        $company = Auth::company();
        if (!$company) {
            if ($request->isAjax()) {
                Response::json(['error' => 'No active company tenant found'], 403);
            }
            Session::flash('error', 'Please select or create a company to proceed.');
            Response::redirect('/companies/create');
        }

        return $next($request);
    }
}
