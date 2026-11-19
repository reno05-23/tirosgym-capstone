<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use LogsActivity;

    public const CATEGORIES = [
        'umum'      => 'Umum',
        'perawatan' => 'Perawatan alat',
        'listrik'   => 'Listrik',
    ];

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function activitySubject(): string
    {
        return 'Pengeluaran';
    }

    public function activityLabel(): string
    {
        return $this->description . ' · ' . Fmt::rp($this->amount) . ' · ' . $this->date->format('d/m/Y');
    }
}
