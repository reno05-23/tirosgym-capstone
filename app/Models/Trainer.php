<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Trainer extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }

    public function incentives()
    {
        return $this->hasMany(Incentive::class);
    }

    public function activitySubject(): string
    {
        return 'PT';
    }
}
