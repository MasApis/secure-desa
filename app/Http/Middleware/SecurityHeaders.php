<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $response = $next($request);

        $response->headers->remove('X-Powered-By');

        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->headers->set(
            'X-Frame-Options',
            'DENY'
        );

        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=()'
        );

        // Isolation origin (temuan ZAP: COOP/CORP belum ada). COEP sengaja
        // tidak diset: require-corp memblokir Google Fonts yang dipakai layout.
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        // CSP di-enforce, kecuali saat Vite dev server aktif (public/hot ada):
        // HMR butuh script dari origin lain sehingga hanya report-only.
        $cspHeader = file_exists(public_path('hot'))
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        $response->headers->set(
            $cspHeader,
            "default-src 'self'; " .
                "base-uri 'self'; " .
                "object-src 'none'; " .
                "frame-ancestors 'none'; " .
                "form-action 'self'; " .
                "script-src 'self'; " .
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
                "font-src 'self' https://fonts.gstatic.com data:; " .
                "img-src 'self' data: blob:; " .
                "connect-src 'self'"
        );

        // HSTS hanya untuk request HTTPS; Caddy juga mengirimnya di produksi.
        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}