<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePortalLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $loginPath = trim((string) config('backpack.base.route_prefix', 'portal'), '/') . '/login';

        if (!$request->isMethod('POST') || trim($request->path(), '/') !== $loginPath) {
            return $next($request);
        }

        $key = 'portal-login:' . Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            abort(429, "Te veel inlogpogingen. Probeer het over {$seconds} seconden opnieuw.");
        }

        /** @var Response $response */
        $response = $next($request);

        if (backpack_auth()->check()) {
            RateLimiter::clear($key);
        } else {
            RateLimiter::hit($key, 60);
        }

        return $response;
    }
}
