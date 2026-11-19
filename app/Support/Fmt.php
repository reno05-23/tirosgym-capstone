<?php

namespace App\Support;

use Carbon\Carbon;

class Fmt
{
    /** Jumlah baris per halaman di semua tabel. */
    public const PER_PAGE = 10;

    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function rp(int|float|string|null $n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    public static function num(int|float|string|null $n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }

    /** Validasi "YYYY-MM"; kalau tidak valid kembalikan bulan berjalan. */
    public static function ym(?string $value): string
    {
        if ($value && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return $value;
        }

        return Carbon::now()->format('Y-m');
    }

    /** @return array{0:string,1:string} tanggal awal & akhir bulan (Y-m-d) */
    public static function monthRange(string $ym): array
    {
        $d = Carbon::createFromFormat('!Y-m', $ym);

        return [$d->copy()->startOfMonth()->toDateString(), $d->copy()->endOfMonth()->toDateString()];
    }

    public static function monthLabel(string $ym): string
    {
        [$y, $m] = explode('-', $ym);

        return self::BULAN[(int) $m] . ' ' . $y;
    }

    public static function addMonths(string $ym, int $n): string
    {
        return Carbon::createFromFormat('!Y-m', $ym)->addMonthsNoOverflow($n)->format('Y-m');
    }

    public static function methodLabel(?string $m): string
    {
        return $m === 'transfer' ? 'Transfer' : 'Cash';
    }

    /** "hari ini", "5 hari lalu", "2 bulan lalu" untuk tanggal terakhir bayar. */
    public static function ago(?string $date): string
    {
        if (! $date) {
            return 'belum pernah';
        }

        $days = (int) Carbon::parse($date)->startOfDay()->diffInDays(Carbon::today(), false);

        if ($days <= 0) {
            return 'hari ini';
        }
        if ($days < 31) {
            return $days . ' hari lalu';
        }
        if ($days < 365) {
            return intdiv($days, 30) . ' bulan lalu';
        }

        return intdiv($days, 365) . ' tahun lalu';
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $second = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first . $second);
    }
}
