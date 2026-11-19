<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Tarif & bagi hasil diatur langsung dari halaman menu yang bersangkutan
 * (Paket Sesi, Regular Bulanan, Member Harian, Tiros Keliling).
 */
class RateController extends Controller
{
    public const KEYS = [
        'paket'    => ['price_paket_8', 'price_paket_16', 'price_paket_20', 'paket_trainer_pct', 'paket_maintenance_pct', 'paket_electricity_pct'],
        'bulanan'  => ['price_bulanan', 'bulanan_maintenance_pct', 'bulanan_electricity_pct'],
        'harian'   => ['price_harian_gym', 'price_harian_pt', 'harian_pt_fee', 'harian_maintenance_pct', 'harian_electricity_pct'],
        'keliling' => ['keliling_trainer_pct'],
        'minum'    => ['price_minum_kecil', 'price_minum_besar'],
    ];

    public function update(Request $request, string $group)
    {
        abort_unless(isset(self::KEYS[$group]), 404);

        $rules = [];
        foreach (self::KEYS[$group] as $key) {
            $max = str_ends_with($key, '_pct') ? 100 : 100000000;
            $rules[$key] = ['required', 'integer', 'min:0', "max:{$max}"];
        }
        $v = $request->validate($rules);

        $all    = array_merge(Setting::values(), $v);
        $errors = [];

        if ($group === 'paket' && $all['paket_trainer_pct'] + $all['paket_maintenance_pct'] + $all['paket_electricity_pct'] > 100) {
            $errors['paket_trainer_pct'] = 'Total persen paket (PT + perawatan + listrik) tidak boleh lebih dari 100.';
        }
        if ($group === 'bulanan' && $all['bulanan_maintenance_pct'] + $all['bulanan_electricity_pct'] > 100) {
            $errors['bulanan_maintenance_pct'] = 'Total persen perawatan + listrik tidak boleh lebih dari 100.';
        }
        if ($group === 'harian') {
            if ($all['harian_maintenance_pct'] + $all['harian_electricity_pct'] > 100) {
                $errors['harian_maintenance_pct'] = 'Total persen perawatan + listrik tidak boleh lebih dari 100.';
            }
            if ($all['harian_pt_fee'] > $all['price_harian_pt']) {
                $errors['harian_pt_fee'] = 'Bagian PT tidak boleh lebih besar dari harga Gym + PT.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        Setting::put($v);

        return back()->with('ok', 'Tarif dan bagi hasil disimpan. Berlaku untuk transaksi baru atau yang diedit; data lama tidak berubah.');
    }
}
