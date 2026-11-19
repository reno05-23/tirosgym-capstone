<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Incentive extends Model
{
    use LogsActivity;

    protected $guarded = [];

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function activitySubject(): string
    {
        return 'Insentif PT';
    }

    public function activityLabel(): string
    {
        return ($this->trainer->name ?? 'PT #' . $this->trainer_id) . ' · ' . $this->month . ' · ' . Fmt::rp($this->amount);
    }

    /** Baris insentif Rp0 yang baru dibuat otomatis tidak perlu dicatat. */
    public function activityShouldLog(string $event): bool
    {
        return ! ($event === 'tambah' && (int) $this->amount === 0);
    }
}
