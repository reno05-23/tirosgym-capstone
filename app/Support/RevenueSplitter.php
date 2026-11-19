<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Semua aturan bagi hasil Tiro's Gym ada di sini (sumber: Pembukuan_Tiros_dummy.xlsx).
 *
 * - paket_8/16/20 : PT 70%, perawatan 5%, listrik 5%, sisanya gym (20%)
 * - bulanan       : perawatan 10%, listrik 10%, sisanya gym (80%)
 * - harian        : Gym + PT -> 35rb untuk PT, sisa (15rb) dibagi perawatan 10% / listrik 10% / gym
 *                   Gym saja -> 15rb dibagi perawatan 10% / listrik 10% / gym
 * - keliling      : PT 70%, Tiros Management 30%
 *
 * Gym selalu = sisa, jadi jumlah semua bagian PASTI sama dengan nominal (tanpa selisih pembulatan).
 */
class RevenueSplitter
{
    public const DEFAULTS = [
        'price_paket_8'            => 400000,
        'price_paket_16'           => 750000,
        'price_paket_20'           => 900000,
        'price_bulanan'            => 150000,
        'price_harian_gym'         => 15000,
        'price_harian_pt'          => 50000,
        'price_minum_kecil'        => 3000,
        'price_minum_besar'        => 5000,
        'harian_pt_fee'            => 35000,
        'paket_trainer_pct'        => 70,
        'paket_maintenance_pct'    => 5,
        'paket_electricity_pct'    => 5,
        'bulanan_maintenance_pct'  => 10,
        'bulanan_electricity_pct'  => 10,
        'harian_maintenance_pct'   => 10,
        'harian_electricity_pct'   => 10,
        'keliling_trainer_pct'     => 70,
    ];

    /** @var array<string,int> */
    private array $s;

    /** @param array<string,int|string> $settings */
    public function __construct(array $settings = [])
    {
        $this->s = [];
        foreach (self::DEFAULTS as $key => $default) {
            $this->s[$key] = isset($settings[$key]) ? (int) $settings[$key] : $default;
        }
    }

    public static function fromSettings(): self
    {
        return new self(\App\Models\Setting::values());
    }

    /** Nominal standar untuk jenis transaksi (null kalau bebas diisi, misal keliling). */
    public function defaultAmount(string $type, ?string $variant = null): ?int
    {
        return match ($type) {
            'paket_8'  => $this->s['price_paket_8'],
            'paket_16' => $this->s['price_paket_16'],
            'paket_20' => $this->s['price_paket_20'],
            'bulanan'  => $this->s['price_bulanan'],
            'harian'   => $variant === 'gym_pt' ? $this->s['price_harian_pt'] : $this->s['price_harian_gym'],
            default    => null,
        };
    }

    /** @return array{trainer_share:int,gym_share:int,maintenance_share:int,electricity_share:int,management_share:int} */
    public function split(string $type, int $amount, ?string $variant = null): array
    {
        $trainer = 0;
        $management = 0;
        $maintenance = 0;
        $electricity = 0;

        switch ($type) {
            case 'paket_8':
            case 'paket_16':
            case 'paket_20':
                $trainer     = $this->pct($amount, $this->s['paket_trainer_pct']);
                $maintenance = $this->pct($amount, $this->s['paket_maintenance_pct']);
                $electricity = $this->pct($amount, $this->s['paket_electricity_pct']);
                $gym         = $amount - $trainer - $maintenance - $electricity;
                break;

            case 'bulanan':
                $maintenance = $this->pct($amount, $this->s['bulanan_maintenance_pct']);
                $electricity = $this->pct($amount, $this->s['bulanan_electricity_pct']);
                $gym         = $amount - $maintenance - $electricity;
                break;

            case 'harian':
                $trainer     = $variant === 'gym_pt' ? min($this->s['harian_pt_fee'], $amount) : 0;
                $base        = $amount - $trainer;
                $maintenance = $this->pct($base, $this->s['harian_maintenance_pct']);
                $electricity = $this->pct($base, $this->s['harian_electricity_pct']);
                $gym         = $base - $maintenance - $electricity;
                break;

            case 'keliling':
                $trainer    = $this->pct($amount, $this->s['keliling_trainer_pct']);
                $management = $amount - $trainer;
                $gym        = 0;
                break;

            default:
                throw new InvalidArgumentException("Jenis transaksi tidak dikenal: {$type}");
        }

        return [
            'trainer_share'     => $trainer,
            'gym_share'         => $gym,
            'maintenance_share' => $maintenance,
            'electricity_share' => $electricity,
            'management_share'  => $management,
        ];
    }

    /** Persen dari nominal, dibulatkan ke rupiah terdekat. */
    private function pct(int $amount, int $pct): int
    {
        return intdiv($amount * $pct + 50, 100);
    }
}
