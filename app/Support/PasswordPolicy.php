<?php

namespace App\Support;

use Closure;

/** Aturan password: minimal 8 karakter, ada huruf besar, ada angka. */
final class PasswordPolicy
{
    public const HINT = 'Min. 8 karakter, ada huruf besar dan angka';

    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $v = (string) $value;
            if (mb_strlen($v) < 8) {
                $fail('Password minimal 8 karakter.');
            } elseif (! preg_match('/\p{Lu}/u', $v)) {
                $fail('Password harus mengandung minimal satu huruf besar.');
            } elseif (! preg_match('/\d/', $v)) {
                $fail('Password harus mengandung minimal satu angka.');
            }
        };
    }

    public static function messages(): array
    {
        return [
            'password.required'                 => 'Password wajib diisi.',
            'password.confirmed'                => 'Konfirmasi password tidak sama.',
            'current_password.required'         => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
        ];
    }
}
