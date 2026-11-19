<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    /**
     * Catat satu kejadian. Kalau gagal menulis log, proses utama (simpan transaksi dll.) tidak ikut gagal.
     */
    public static function record(string $action, string $subject, string $description, ?string $actorName = null): void
    {
        try {
            $user = auth()->user();

            static::create([
                'user_id'     => $user?->id,
                'user_name'   => Str::limit($actorName ?? ($user?->name ?? 'Sistem'), 150, ''),
                'action'      => $action,
                'subject'     => $subject,
                'description' => Str::limit($description, 500, '…'),
                'ip'          => request()->ip(),
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
