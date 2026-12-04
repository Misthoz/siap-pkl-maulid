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
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->buildCsp($nonce));
        }

        return $response;
    }

    private function buildCsp(string $nonce): string
    {
        $scriptSrc = ["'self'", "'nonce-{$nonce}'"];
        $styleSrc = ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'];
        $connectSrc = ["'self'"];

        if (app()->isLocal() && file_exists(public_path('hot'))) {
            $hotUrl = trim((string) file_get_contents(public_path('hot')));
            $parsed = parse_url($hotUrl);

            if (is_array($parsed) && isset($parsed['host'])) {
                $scheme = $parsed['scheme'] ?? 'http';
                $host = $parsed['host'];
                $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
                $httpOrigin = "{$scheme}://{$host}{$port}";
                $wsScheme = $scheme === 'https' ? 'wss' : 'ws';
                $wsOrigin = "{$wsScheme}://{$host}{$port}";

                $scriptSrc[] = $httpOrigin;
                $styleSrc[] = $httpOrigin;
                $connectSrc[] = $httpOrigin;
                $connectSrc[] = $wsOrigin;
            }
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            'script-src '.implode(' ', $scriptSrc),
            'style-src '.implode(' ', $styleSrc),
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            'connect-src '.implode(' ', $connectSrc),
        ];

        return implode('; ', $directives);
    }
}
