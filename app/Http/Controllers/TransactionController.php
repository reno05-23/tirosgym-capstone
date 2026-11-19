<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Setting;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Support\Fmt;
use App\Support\RevenueSplitter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Satu controller untuk 4 menu pemasukan client:
 * paket (8x/16x/20x), bulanan, harian, keliling.
 */
class TransactionController extends Controller
{
    public const GROUPS = [
        'paket' => [
            'title'   => 'Paket Sesi',
            'icon'    => 'bi-calendar-check',
            'types'   => ['paket_8' => '8x Sesi', 'paket_16' => '16x Sesi', 'paket_20' => '20x Sesi'],
            'trainer' => 'required',
        ],
        'bulanan' => [
            'title'   => 'Regular Bulanan',
            'icon'    => 'bi-arrow-repeat',
            'types'   => ['bulanan' => 'Regular Bulanan'],
            'trainer' => 'none',
        ],
        'harian' => [
            'title'   => 'Member Harian',
            'icon'    => 'bi-sun',
            'types'   => ['harian' => 'Member Harian'],
            'trainer' => 'optional',
        ],
        'keliling' => [
            'title'   => 'Tiros Keliling',
            'icon'    => 'bi-geo-alt',
            'types'   => ['keliling' => 'Tiros Keliling'],
            'trainer' => 'required',
        ],
    ];

    private function cfg(string $group): array
    {
        abort_unless(isset(self::GROUPS[$group]), 404);

        return self::GROUPS[$group];
    }

    /** Data ringkas semua member untuk panel "member yang sama / orang lain" di form pembayaran. */
    private function memberOptions()
    {
        return Member::with('trainer')
            ->withMax('transactions', 'date')
            ->orderBy('name')->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'id'      => $m->id,
                'name'    => $m->name,
                'phone'   => $m->phone,
                'trainer' => $m->trainer->name ?? null,
                'last'    => $m->transactions_max_date ? Fmt::ago($m->transactions_max_date) : null,
            ])
            ->values();
    }

    private function prices(): array
    {
        $s = RevenueSplitter::fromSettings();

        return [
            'paket_8'    => $s->defaultAmount('paket_8'),
            'paket_16'   => $s->defaultAmount('paket_16'),
            'paket_20'   => $s->defaultAmount('paket_20'),
            'bulanan'    => $s->defaultAmount('bulanan'),
            'harian_gym' => $s->defaultAmount('harian', 'gym'),
            'harian_pt'  => $s->defaultAmount('harian', 'gym_pt'),
        ];
    }

    public function index(Request $request, string $group)
    {
        $cfg = $this->cfg($group);
        $ym  = Fmt::ym($request->query('bulan'));
        [$start, $end] = Fmt::monthRange($ym);

        $base = Transaction::whereIn('type', array_keys($cfg['types']))
            ->whereBetween('date', [$start, $end]);

        $filter = $request->query('type');
        if ($filter && isset($cfg['types'][$filter])) {
            $base->where('type', $filter);
        }

        // Total dihitung di database untuk SELURUH bulan, bukan hanya halaman yang tampil
        $totals = (clone $base)->toBase()->selectRaw(
            'COUNT(*) AS n, COALESCE(SUM(amount),0) AS amount, COALESCE(SUM(trainer_share),0) AS trainer_share, '
            . 'COALESCE(SUM(gym_share),0) AS gym_share, COALESCE(SUM(maintenance_share),0) AS maintenance_share, '
            . 'COALESCE(SUM(electricity_share),0) AS electricity_share, COALESCE(SUM(management_share),0) AS management_share'
        )->first();

        // Terbaru di atas, supaya data yang baru dicatat langsung terlihat di halaman 1
        $rows = $base->with('trainer')->orderByDesc('date')->orderByDesc('id')
            ->paginate(Fmt::PER_PAGE)->withQueryString();

        return view('transaksi.index', [
            'group'    => $group,
            'cfg'      => $cfg,
            'ym'       => $ym,
            'filter'   => $filter,
            'rows'     => $rows,
            'totals'   => $totals,
            'trainers' => Trainer::where('is_active', true)->orderBy('name')->get(),
            'prices'   => $this->prices(),
            'rates'    => Setting::values(),
            'memberNames' => Member::orderBy('name')->pluck('name')->unique()->values(),
            'memberOptions' => $this->memberOptions(),
        ]);
    }

    public function store(Request $request, string $group)
    {
        $cfg  = $this->cfg($group);
        $data = $this->prepare($request, $group, $cfg);

        Transaction::create($data);

        return redirect()
            ->route('transaksi.index', ['group' => $group, 'bulan' => substr($data['date'], 0, 7)])
            ->with('ok', 'Data berhasil ditambahkan.');
    }

    public function edit(string $group, Transaction $transaction)
    {
        $cfg = $this->cfg($group);
        abort_unless(isset($cfg['types'][$transaction->type]), 404);

        return view('transaksi.edit', [
            'group'    => $group,
            'cfg'      => $cfg,
            'tx'       => $transaction->load('member'),
            'ym'     => $transaction->date->format('Y-m'),
            'trainers' => Trainer::orderBy('name')->get(),
            'prices'   => $this->prices(),
            'memberNames' => Member::orderBy('name')->pluck('name')->unique()->values(),
            'memberOptions' => $this->memberOptions(),
        ]);
    }

    public function update(Request $request, string $group, Transaction $transaction)
    {
        $cfg = $this->cfg($group);
        abort_unless(isset($cfg['types'][$transaction->type]), 404);

        $data = $this->prepare($request, $group, $cfg, $transaction);
        $transaction->update($data);

        return redirect()
            ->route('transaksi.index', ['group' => $group, 'bulan' => substr($data['date'], 0, 7)])
            ->with('ok', 'Data berhasil diperbarui.');
    }

    public function destroy(string $group, Transaction $transaction)
    {
        $this->cfg($group);
        $ym = $transaction->date->format('Y-m');
        $transaction->delete();

        return redirect()
            ->route('transaksi.index', ['group' => $group, 'bulan' => $ym])
            ->with('ok', 'Data dihapus.');
    }

    /**
     * Nominal ditentukan sistem dari tarif (menu Atur tarif), bukan dari isian user.
     * Hanya jenis tanpa tarif tetap (mis. Tiros Keliling) yang nominalnya diisi manual.
     * Saat edit tanpa ganti jenis, nominal lama dipertahankan supaya data bulan lama tidak berubah.
     */
    private function resolveAmount(string $group, array $v, ?string $variant, RevenueSplitter $splitter, ?Transaction $existing): int
    {
        if ($group === 'harian') {
            // Edit tanpa mengubah jenis dan jumlah orang: nominal lama dipertahankan (tarif bisa sudah naik).
            if ($existing && $existing->variant === $variant && (int) $existing->qty === (int) $v['qty']) {
                return (int) $existing->amount;
            }

            return (int) $splitter->defaultAmount('harian', $variant) * (int) $v['qty'];
        }

        $default = $splitter->defaultAmount($v['type']);
        if ($default === null) {
            if (empty($v['amount'])) {
                throw ValidationException::withMessages(['amount' => 'Nominal wajib diisi.']);
            }

            return (int) $v['amount'];
        }

        if ($existing && $existing->type === $v['type']) {
            return (int) $existing->amount;
        }

        return (int) $default;
    }

    /** Validasi input + hitung bagi hasil. */
    private function prepare(Request $request, string $group, array $cfg, ?Transaction $existing = null): array
    {
        $rules = [
            'date'           => ['required', 'date'],
            'client_name'    => ['required', 'string', 'max:100'],
            'phone'          => ['nullable', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'member_choice'  => ['nullable', 'string', 'max:20'],
            'type'          => ['required', Rule::in(array_keys($cfg['types']))],
            'payment_method' => ['required', Rule::in(['cash', 'transfer'])],
            'note'           => ['nullable', 'string', 'max:255'],
        ];

        if ($group === 'harian') {
            $rules['variant'] = ['required', Rule::in(['gym', 'gym_pt'])];
            $rules['qty']     = ['nullable', 'integer', 'min:1', 'max:50'];
        } else {
            $rules['amount'] = ['nullable', 'integer', 'min:1', 'max:100000000'];
        }

        if ($group === 'bulanan') {
            $rules['period'] = ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'];
        }

        if ($cfg['trainer'] === 'required') {
            $rules['trainer_id'] = ['required', 'exists:trainers,id'];
        } elseif ($cfg['trainer'] === 'optional') {
            $rules['trainer_id'] = [
                Rule::requiredIf(fn () => $request->input('variant') === 'gym_pt'),
                'nullable',
                'exists:trainers,id',
            ];
        }

        $v = $request->validate($rules);

        $splitter = RevenueSplitter::fromSettings();
        $variant  = $group === 'harian' ? $v['variant'] : null;
        // Rombongan (jumlah orang) hanya untuk Gym saja; Gym + PT selalu 1 orang.
        $v['qty'] = ($group === 'harian' && $variant === 'gym') ? (int) ($v['qty'] ?? 1) : 1;
        $amount   = $this->resolveAmount($group, $v, $variant, $splitter, $existing);

        $trainerId = $v['trainer_id'] ?? null;
        if ($group === 'harian' && $variant !== 'gym_pt') {
            $trainerId = null;
        }
        if ($cfg['trainer'] === 'none') {
            $trainerId = null;
        }

        // Nama member unik: nama yang sudah terdaftar hanya boleh dipakai untuk member itu sendiri.
        // Orang lain dengan nama sama harus diberi pembeda pada namanya (mis. "Riski B.").
        $name    = Member::normalizeName($v['client_name']);
        $choice  = $v['member_choice'] ?? null;
        $matches = Member::byName($name)->get();

        if ($matches->isEmpty()) {
            $choice = null; // nama baru -> member baru
        } elseif ($choice === null || ! ctype_digit($choice) || ! $matches->contains('id', (int) $choice)) {
            throw ValidationException::withMessages([
                'client_name' => 'Nama "' . $name . '" sudah terdaftar. Pilih "Member yang sama" jika orangnya sama, atau tambahkan pembeda pada nama (mis. "' . $name . ' B.") jika orang lain.',
            ]);
        }

        // Member dibuat/dicari + No. HP & PT utama ikut tersimpan (muncul di Data Member & Data PT)
        $member = Member::resolve(
            $name,
            $v['date'],
            $v['phone'] ?? null,
            $trainerId ? (int) $trainerId : null,
            in_array($group, ['paket', 'keliling'], true),
            $choice
        );
        $memberName = $member->name;

        return [
            'type'           => $v['type'],
            'date'           => $v['date'],
            'client_name'    => $memberName,
            'member_id'      => $member->id,
            'amount'         => $amount,
            'qty'            => $v['qty'],
            'trainer_id'     => $trainerId,
            'payment_method' => $v['payment_method'],
            'status'         => 'lunas',
            'variant'        => $variant,
            'period'         => $group === 'bulanan' ? $v['period'] : null,
            'note'           => $v['note'] ?? null,
        ] + $splitter->split($v['type'], $amount, $variant);
    }
}
