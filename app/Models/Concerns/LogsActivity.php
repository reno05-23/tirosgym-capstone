<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Support\ActivityLabels;
use Illuminate\Support\Str;

/**
 * Pasang di model: tambah / ubah / hapus otomatis tercatat di Log Aktivitas.
 * Model boleh menimpa activitySubject(), activityLabel(), atau activityShouldLog().
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function ($m) {
            if ($m->activityEnabled('tambah')) {
                ActivityLog::record('tambah', $m->activitySubject(), $m->activityLabel());
            }
        });

        static::updated(function ($m) {
            if (! $m->activityEnabled('ubah')) {
                return;
            }
            $diff = $m->activityDiff();
            if ($diff !== null) {
                ActivityLog::record('ubah', $m->activitySubject(), $m->activityLabel() . ' — ' . $diff);
            }
        });

        static::deleted(function ($m) {
            if ($m->activityEnabled('hapus')) {
                ActivityLog::record('hapus', $m->activitySubject(), $m->activityLabel());
            }
        });
    }

    /** Seeder / artisan tidak dicatat; hanya aksi lewat aplikasi web. */
    protected function activityEnabled(string $event): bool
    {
        return ! app()->runningInConsole() && $this->activityShouldLog($event);
    }

    public function activityShouldLog(string $event): bool
    {
        return true;
    }

    public function activitySubject(): string
    {
        return class_basename($this);
    }

    public function activityLabel(): string
    {
        return (string) ($this->name ?? ('#' . $this->getKey()));
    }

    /** Ringkasan kolom yang berubah, atau null kalau tidak ada yang perlu dicatat. */
    protected function activityDiff(): ?string
    {
        $parts = [];
        foreach ($this->getChanges() as $col => $new) {
            if (in_array($col, ActivityLabels::IGNORED, true)) {
                continue;
            }
            $label = ActivityLabels::FIELDS[$col] ?? $col;

            if (in_array($col, ActivityLabels::MASKED, true)) {
                $parts[] = $label . ' diubah';
                continue;
            }
            $parts[] = $label . ': ' . $this->activityValue($this->getOriginal($col)) . ' → ' . $this->activityValue($new);
        }

        return $parts ? implode('; ', $parts) : null;
    }

    private function activityValue(mixed $v): string
    {
        if ($v === null || $v === '') {
            return '-';
        }
        if (is_bool($v)) {
            return $v ? 'ya' : 'tidak';
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('d/m/Y');
        }

        return Str::limit((string) $v, 40);
    }
}
