<?php

declare(strict_types=1);

namespace App\Middlewares;

use Core\Middleware;
use Core\Request;
use Core\RateLimiter;
use Core\Response;

class RateLimitMiddleware implements Middleware
{
    private int $maxAttempts = 60;
    private int $decaySeconds = 60;

    public function handle(Request $request, callable $next): mixed
    {
        $ip = $request->getClientIp();
        $rateKey = 'rate_ip_' . md5($ip . '_' . $request->getUri());

        if (RateLimiter::tooManyAttempts($rateKey, $this->maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($rateKey);
            if (!headers_sent()) {
                header("Retry-After: {$retryAfter}");
            }
            Response::json([
                'success' => false,
                'error' => 'Too Many Requests',
                'message' => "Rate limit exceeded. Please retry in {$retryAfter} seconds."
            ], 429);
            return null;
        }

        RateLimiter::hit($rateKey, $this->decaySeconds);

        return $next($request);
    }
}
