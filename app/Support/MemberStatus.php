<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Status member dihitung otomatis dari pembayaran terakhir (tidak ada cron / tidak perlu disimpan).
 *
 *  - nonaktif : dimatikan manual oleh pengguna (is_active = false), mengalahkan semuanya
 *  - belum    : belum pernah ada pembayaran
 *  - aktif    : masa aktif belum lewat
 *  - selesai  : masa aktif sudah lewat
 *
 * Masa aktif = tanggal bayar terakhir + 1 bulan (inklusif).
 * Pengecualian: Member Harian hanya aktif di hari kunjungan itu.
 */
final class MemberStatus
{
    public const AKTIF    = 'aktif';
    public const SELESAI  = 'selesai';
    public const NONAKTIF = 'nonaktif';
    public const BELUM    = 'belum';

    /** Jenis transaksi yang masa aktifnya cuma hari itu. Ubah di sini kalau aturan owner berbeda. */
    public const SAME_DAY_TYPES = ['harian'];

    /** Lama masa aktif (bulan) untuk jenis lainnya. */
    public const ACTIVE_MONTHS = 1;

    public const LABELS = [
        self::AKTIF    => 'Aktif',
        self::SELESAI  => 'Selesai',
        self::NONAKTIF => 'Nonaktif',
        self::BELUM    => 'Belum bayar',
    ];

    public const PILLS = [
        self::AKTIF    => 'ok',
        self::SELESAI  => 'warn',
        self::NONAKTIF => 'off',
        self::BELUM    => '',
    ];

    /** Tanggal terakhir masa aktif (Y-m-d), atau null kalau belum pernah bayar. */
    public static function activeUntil(?string $lastDate, ?string $lastType): ?string
    {
        if (! $lastDate) {
            return null;
        }
        $d = new DateTimeImmutable(substr($lastDate, 0, 10));

        if ($lastType !== null && in_array($lastType, self::SAME_DAY_TYPES, true)) {
            return $d->format('Y-m-d');
        }

        // Tambah bulan tanpa meluber (31 Jan + 1 bulan = 28/29 Feb, bukan 3 Mar)
        $y = (int) $d->format('Y');
        $m = (int) $d->format('n') + self::ACTIVE_MONTHS;
        $y += intdiv($m - 1, 12);
        $m = (($m - 1) % 12) + 1;
        $dim = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');

        return sprintf('%04d-%02d-%02d', $y, $m, min((int) $d->format('j'), $dim));
    }

    /** @return array{0:string,1:?string} [status, tanggal terakhir masa aktif] */
    public static function resolve(bool $isActive, ?string $lastDate, ?string $lastType, string $today): array
    {
        $until = self::activeUntil($lastDate, $lastType);

        if (! $isActive) {
            return [self::NONAKTIF, $until];
        }
        if ($until === null) {
            return [self::BELUM, null];
        }

        return [$until >= substr($today, 0, 10) ? self::AKTIF : self::SELESAI, $until];
    }
}
