<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keluar otomatis kalau tidak ada aktivitas lebih dari 1 jam, termasuk untuk login "Ingat saya".
 *
 * Sesi biasa sudah dibatasi SESSION_LIFETIME. Cookie "Ingat saya" tidak, jadi waktu aktivitas terakhir
 * disimpan di cookie terenkripsi 'tiros_seen'. Kalau login dipulihkan dari cookie "Ingat saya" dan
 * aktivitas terakhir sudah lebih dari 1 jam (atau tidak tercatat), user dikeluarkan.
 */
class IdleTimeout
{
    public const MAX_IDLE_SECONDS = 3600;
    private const COOKIE = 'tiros_seen';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user(); // memicu pemulihan login dari cookie "Ingat saya" bila ada

        if ($user && Auth::viaRemember()) {
            $seen = (int) $request->cookie(self::COOKIE);

            if ($seen <= 0 || time() - $seen > self::MAX_IDLE_SECONDS) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Cookie::queue(Cookie::forget(self::COOKIE));

                return redirect()->route('login')
                    ->with('status', 'Sesi berakhir karena tidak ada aktivitas lebih dari 1 jam. Silakan masuk lagi.');
            }
        }

        $response = $next($request);

        if (Auth::check()) {
            // Perbarui waktu aktivitas terakhir (cookie bertahan 30 hari, batas idle tetap 1 jam)
            Cookie::queue(self::COOKIE, (string) time(), 60 * 24 * 30);
        }

        return $response;
    }
}
