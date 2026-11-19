<?php

namespace App\Models;

use App\Support\RevenueSplitter;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use LogsActivity;

    protected $primaryKey = 'name';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    /** Semua pengaturan (nilai tersimpan, atau default kalau belum ada). @return array<string,int> */
    public static function values(): array
    {
        $stored = static::query()->pluck('value', 'name')->all();
        $out = [];
        foreach (RevenueSplitter::DEFAULTS as $key => $default) {
            $out[$key] = isset($stored[$key]) ? (int) $stored[$key] : $default;
        }

        return $out;
    }

    /** @param array<string,int|string> $values */
    public static function put(array $values): void
    {
        foreach ($values as $name => $value) {
            static::updateOrCreate(['name' => $name], ['value' => (string) $value]);
        }
    }

    public function activitySubject(): string
    {
        return 'Tarif & bagi hasil';
    }

    public function activityLabel(): string
    {
        return $this->name . ' = ' . $this->value;
    }
}
