<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal yang WAJIB ada: daftar PT + pengaturan bagi hasil + akun Owner/Admin (dari .env).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar PT awal diatur lewat .env (pisahkan dengan koma), mis. SEED_TRAINERS="Nama A,Nama B".
        // Bawaannya hanya nama contoh supaya data asli tidak ikut tersimpan di repo.
        $names = array_filter(array_map('trim', explode(',', (string) env('SEED_TRAINERS', 'PT Contoh 1,PT Contoh 2'))));
        foreach ($names as $name) {
            Trainer::firstOrCreate(['name' => $name], ['is_active' => true]);
        }

        // Tidak menimpa nilai yang sudah diubah owner
        Setting::put(Setting::values());

        // Akun awal dibuat hanya kalau email dan password-nya diisi di .env (tidak ada password bawaan di kode).
        // Isi: OWNER_EMAIL, OWNER_PASSWORD, ADMIN_EMAIL, ADMIN_PASSWORD. Hanya dibuat kalau emailnya belum ada.
        foreach ([
            ['OWNER', 'Owner Tiro\'s Gym', User::ROLE_OWNER],
            ['ADMIN', 'Admin Tiro\'s Gym', User::ROLE_ADMIN],
        ] as [$prefix, $label, $role]) {
            $email = env($prefix . '_EMAIL');
            $password = env($prefix . '_PASSWORD');

            if (! $email || ! $password) {
                $this->command?->warn("Akun {$prefix} dilewati: isi {$prefix}_EMAIL dan {$prefix}_PASSWORD di .env.");
                continue;
            }

            User::firstOrCreate(['email' => $email], ['name' => $label, 'password' => $password, 'role' => $role]);
        }
    }
}