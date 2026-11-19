<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan untuk semua halaman aplikasi. */
class SecurityHeaders
{
    /**
     * Semua aset (Bootstrap, ikon, Chart.js, font) ada di folder public/ sendiri, jadi cukup 'self'.
     * 'unsafe-inline' dibutuhkan karena halaman memakai <script> dan style="" inline.
     */
    private const CSP = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; "
        . "font-src 'self' data:; "
        . "connect-src 'self'; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('Content-Security-Policy', self::CSP);
        $h->set('X-Frame-Options', 'DENY');                       // tidak bisa dibuka di dalam iframe situs lain
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Halaman berisi data keuangan: jangan disimpan di cache browser (tombol Back setelah logout)
        $h->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $h->set('Pragma', 'no-cache');

        // HSTS hanya dikirim lewat HTTPS
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=15552000');
        }

        return $response;
    }
}
