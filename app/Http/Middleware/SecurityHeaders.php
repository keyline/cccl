<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self "https://www.paypal.com")');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self' https://www.paypal.com https://www.sandbox.paypal.com",
            "script-src 'self' 'unsafe-eval' 'nonce-".Vite::cspNonce()."' https://www.paypal.com https://www.sandbox.paypal.com https://*.paypalobjects.com",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https://www.paypal.com https://www.sandbox.paypal.com https://*.paypalobjects.com",
            "connect-src 'self' https://www.paypal.com https://www.sandbox.paypal.com https://*.paypalobjects.com",
            "frame-src https://www.paypal.com https://www.sandbox.paypal.com",
            "font-src 'self' data:",
        ]));

        if ($request->is('admin/*') || $request->is('admin') ||
            $request->is('miami-dance/thank-you/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
