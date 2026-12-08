<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $isApi = $request->is('api/*');
        $nonce = null;

        if (! $isApi) {
            $nonce = base64_encode(random_bytes(16));
            View::share('cspNonce', $nonce);
            Vite::useCspNonce($nonce);
        }

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        if ($request->isSecure() && config('security.hsts')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($isApi || $request->user()) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        if (! $isApi) {
            $this->applyCsp($response, (string) $nonce);
        }

        return $response;
    }

    private function applyCsp(Response $response, string $nonce): void
    {
        $mode = config('security.csp_mode');

        if (! in_array($mode, ['enforce', 'report-only'], true)) {
            return;
        }

        $name = $mode === 'enforce' ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
        $response->headers->set($name, $this->policy($nonce));
    }

    private function policy(string $nonce): string
    {
        $dev = Vite::isRunningHot() ? ' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173' : '';
        $devSockets = Vite::isRunningHot() ? ' ws://localhost:5173 ws://127.0.0.1:5173 ws://[::1]:5173' : '';

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' https://unpkg.com{$dev}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net https://unpkg.com{$dev}",
            "img-src 'self' data: https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://unpkg.com",
            "font-src 'self' data: https://fonts.bunny.net",
            "connect-src 'self'{$dev}{$devSockets}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];

        if (app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
