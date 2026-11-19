<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    private const MAX_REQUEST = 5;    // permintaan tautan per IP
    private const WINDOW      = 900;  // dalam 15 menit

    private function limiter(): RateLimiter
    {
        return new RateLimiter(Cache::store('file'));
    }

    public function showRequest()
    {
        return view('auth.lupa-sandi');
    }

    public function sendLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email belum benar.',
        ]);

        $key = 'reset:ip:' . $request->ip();
        if ($this->limiter()->tooManyAttempts($key, self::MAX_REQUEST)) {
            $sec = $this->limiter()->availableIn($key);
            throw ValidationException::withMessages([
                'email' => sprintf('Terlalu sering meminta tautan. Coba lagi dalam %d menit.', max(1, (int) ceil($sec / 60))),
            ]);
        }
        $this->limiter()->hit($key, self::WINDOW);

        try {
            $status = Password::sendResetLink(['email' => $data['email']]);
        } catch (\Throwable $e) {
            // Biasanya pengaturan MAIL_* di .env belum benar. Detailnya masuk storage/logs/laravel.log.
            report($e);
            ActivityLog::record('reset_sandi', 'Lupa sandi', 'Gagal mengirim email reset (cek pengaturan MAIL di .env)', $data['email']);

            return back()->withInput()->withErrors(['email' => 'Email belum bisa dikirim saat ini. Hubungi pengelola aplikasi.']);
        }

        if ($status === Password::RESET_LINK_SENT) {
            ActivityLog::record('reset_sandi', 'Lupa sandi', 'Tautan reset password dikirim', $data['email']);
        }

        // Jawaban sama untuk email terdaftar maupun tidak, supaya orang luar tidak bisa menebak email akun.
        return back()->with('status', 'Kalau email itu terdaftar, tautan untuk mengatur ulang password sudah dikirim. Cek kotak masuk (dan folder spam).');
    }

    public function showReset(Request $request, string $token)
    {
        $email = (string) $request->query('email', '');

        // Cek token dulu sebelum form tampil: tautan yang sudah dipakai / kedaluwarsa / salah
        // langsung diarahkan ke halaman "tautan tidak valid" supaya user tahu harus minta tautan baru.
        $user = $email !== '' ? Password::broker()->getUser(['email' => $email]) : null;
        if (! $user || ! Password::broker()->tokenExists($user, $token)) {
            return response()->view('auth.reset-tidak-valid', [], 410);
        }

        return view('auth.reset-sandi', ['token' => $token, 'email' => $email]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], PasswordPolicy::messages() + ['email.required' => 'Email wajib diisi.']);

        $status = Password::reset(
            $data,
            function ($user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Semua sesi lama akun ini ikut keluar
                DB::table('sessions')->where('user_id', $user->id)->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            ActivityLog::record('reset_sandi', 'Lupa sandi', 'Reset password gagal (tautan salah/kedaluwarsa)', $data['email']);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        ActivityLog::record('reset_sandi', 'Lupa sandi', 'Password berhasil diatur ulang lewat email', $data['email']);

        return redirect()->route('login')->with('status', 'Password sudah diganti. Silakan masuk dengan password baru.');
    }
}
