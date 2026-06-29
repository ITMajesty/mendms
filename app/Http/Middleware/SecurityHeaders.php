<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeaders middleware
 *
 * Menambahkan security headers pada setiap response untuk mencegah:
 * - Clickjacking (X-Frame-Options)
 * - MIME type sniffing (X-Content-Type-Options)
 * - XSS attacks (X-XSS-Protection)
 * - Content injection (Content-Security-Policy)
 * - Information leakage (X-Powered-By removal)
 *
 * Juga menangani favicon.ico dengan benar agar tidak memunculkan
 * kerentanan yang dideteksi ZAP scanner.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // ── Handle favicon.ico cleanly (no-content, no error leak) ──────
        if ($request->is('favicon.ico')) {
            return response()->noContent()
                ->header('Cache-Control', 'public, max-age=86400')
                ->header('X-Content-Type-Options', 'nosniff');
        }

        /** @var Response $response */
        $response = $next($request);

        // ── Remove server information headers ────────────────────────────
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // ── Anti-clickjacking ────────────────────────────────────────────
        $response->headers->set('X-Frame-Options', 'DENY');

        // ── MIME type sniffing prevention ────────────────────────────────
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // ── Legacy XSS protection (IE/Edge) ─────────────────────────────
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // ── Referrer Policy ──────────────────────────────────────────────
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // ── Permissions Policy ───────────────────────────────────────────
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // ── Content Security Policy (API responses are JSON, no inline scripts needed) ──
        if ($request->is('api/*') || $request->expectsJson()) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'none'; frame-ancestors 'none';"
            );
        }

        // ── Strict Transport Security (HSTS) — aktifkan saat production ──
        if (app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains; preload'
            );
        }

        return $response;
    }
}
