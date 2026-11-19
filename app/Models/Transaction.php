<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use LogsActivity;

    public const TYPE_LABELS = [
        'paket_8'  => '8x Sesi',
        'paket_16' => '16x Sesi',
        'paket_20' => '20x Sesi',
        'bulanan'  => 'Regular Bulanan',
        'harian'   => 'Member Harian',
        'keliling' => 'Tiros Keliling',
    ];

    public const VARIANT_LABELS = [
        'gym'    => 'Gym saja',
        'gym_pt' => 'Gym + PT',
    ];

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function getTypeLabelAttribute(): string
    {
        if ($this->type === 'harian' && $this->variant) {
            return self::VARIANT_LABELS[$this->variant] ?? 'Member Harian';
        }

        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function activitySubject(): string
    {
        return 'Transaksi';
    }

    public function activityLabel(): string
    {
        return $this->type_label . ' · ' . $this->client_name . ' · ' . Fmt::rp($this->amount) . ' · ' . $this->date->format('d/m/Y');
    }
}
