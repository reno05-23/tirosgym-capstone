<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const MAX_PER_ACCOUNT = 5;   // salah 5x untuk email yang sama -> dikunci
    private const MAX_PER_IP      = 15;  // salah 15x dari komputer yang sama (ganti-ganti email) -> dikunci
    private const LOCK_SECONDS    = 300; // lama kunci: 5 menit

    /**
     * Pembatas percobaan login. Sengaja pakai cache "file" supaya tetap jalan
     * walau CACHE_STORE di .env berbeda-beda (array tidak menyimpan antar-request).
     */
    private function limiter(): RateLimiter
    {
        return new RateLimiter(Cache::store('file'));
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $limiter    = $this->limiter();
        $accountKey = 'login:acct:' . Str::lower($credentials['email']) . '|' . $request->ip();
        $ipKey      = 'login:ip:' . $request->ip();

        // Cek kunci SEBELUM memeriksa password, jadi password benar pun ditolak selama dikunci
        foreach ([[$accountKey, self::MAX_PER_ACCOUNT], [$ipKey, self::MAX_PER_IP]] as [$key, $max]) {
            if ($limiter->tooManyAttempts($key, $max)) {
                $sec = $limiter->availableIn($key);
                throw ValidationException::withMessages([
                    'email' => sprintf(
                        'Terlalu banyak percobaan login. Coba lagi dalam %d menit %d detik.',
                        intdiv($sec, 60),
                        $sec % 60
                    ),
                ]);
            }
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $limiter->hit($accountKey, self::LOCK_SECONDS);
            $limiter->hit($ipKey, self::LOCK_SECONDS);

            $left = max(0, self::MAX_PER_ACCOUNT - $limiter->attempts($accountKey));
            ActivityLog::record(
                $left > 0 ? 'login_gagal' : 'terkunci',
                'Login',
                $left > 0 ? 'Login gagal untuk email ' . $credentials['email'] : 'Akun dikunci 5 menit setelah 5x salah login: ' . $credentials['email'],
                'Belum login'
            );
            throw ValidationException::withMessages([
                'email' => $left > 0
                    ? "Email atau password salah. Sisa percobaan: {$left}."
                    : 'Email atau password salah. Akun dikunci 5 menit.',
            ]);
        }

        $limiter->clear($accountKey);
        $limiter->clear($ipKey);
        $request->session()->regenerate();
        ActivityLog::record('login', 'Login', 'Berhasil masuk');

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', 'Login', 'Keluar dari aplikasi');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Kamu sudah keluar.');
    }
}
