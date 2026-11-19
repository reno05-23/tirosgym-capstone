<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class DrinkSale extends Model
{
    use LogsActivity;

    /** Barang yang dijual => kunci tarif di tabel settings (diatur Owner lewat Atur tarif). */
    public const ITEMS = [
        'Air minum kecil' => 'price_minum_kecil',
        'Air minum besar' => 'price_minum_besar',
    ];

    public const CATEGORY = 'Air minum';

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function activitySubject(): string
    {
        return 'Penjualan minum';
    }

    public function activityLabel(): string
    {
        return $this->item_name . ' x' . $this->qty . ' · ' . Fmt::rp($this->total);
    }
}
