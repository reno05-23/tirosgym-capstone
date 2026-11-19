<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'joined_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /** Transaksi terbaru (tanggal terakhir; kalau sama, id terbesar). */
    public function lastTransaction()
    {
        return $this->hasOne(Transaction::class)->ofMany(['date' => 'max', 'id' => 'max']);
    }

    public static function normalizeName(string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /** Semua member dengan nama ini (tanpa beda huruf besar/kecil). Bisa lebih dari satu kalau ada nama kembar. */
    public static function byName(string $name)
    {
        return static::whereRaw('LOWER(name) = ?', [mb_strtolower(static::normalizeName($name))])->orderBy('id');
    }

    /**
     * Tentukan member untuk sebuah transaksi.
     *
     * $choice:
     *   - id (angka) -> pakai member itu
     *   - null       -> cari berdasarkan nama (member pertama), kalau belum ada dibuat baru
     *                   (dipakai seeder; form pembayaran selalu mengirim pilihan kalau nama sudah ada)
     */
    public static function resolve(
        string $name,
        ?string $date = null,
        ?string $phone = null,
        ?int $trainerId = null,
        bool $overrideTrainer = false,
        $choice = null
    ): self {
        $name  = static::normalizeName($name);
        $phone = $phone !== null && trim($phone) !== '' ? trim($phone) : null;

        $member = is_numeric($choice)
            ? static::byName($name)->where('id', (int) $choice)->first()
            : static::byName($name)->first();

        if (! $member) {
            return static::create([
                'name'       => $name,
                'phone'      => $phone,
                'trainer_id' => $trainerId,
                'joined_at'  => $date ?: now()->toDateString(),
                'is_active'  => true,
            ]);
        }

        $changes = [];

        // joined_at selalu tanggal transaksi paling awal
        if ($date && $member->joined_at && $date < $member->joined_at->toDateString()) {
            $changes['joined_at'] = $date;
        }
        // No. HP hanya diisi kalau member belum punya (ubah nomor lewat Edit member)
        if ($phone && ! $member->phone) {
            $changes['phone'] = $phone;
        }
        // PT utama: paket/keliling = PT terbaru; harian hanya mengisi kalau masih kosong
        if ($trainerId && ($overrideTrainer || ! $member->trainer_id)) {
            $changes['trainer_id'] = $trainerId;
        }

        if ($changes) {
            $member->update($changes);
        }

        return $member;
    }

    public function activitySubject(): string
    {
        return 'Member';
    }
}
