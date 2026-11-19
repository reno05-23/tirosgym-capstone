<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Trainer;
use App\Support\Fmt;
use App\Support\MemberStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $all = Member::with(['trainer', 'lastTransaction'])
            ->withCount('transactions')
            ->withSum('transactions', 'amount')
            ->withMax('transactions', 'date')
            ->orderBy('name')->orderBy('id')
            ->get();

        $today = Carbon::today();
        $todayStr = $today->toDateString();
        $thisMonth = $today->format('Y-m');

        // Status otomatis: Aktif / Selesai (masa aktif 1 bulan habis) / Nonaktif (manual) / Belum bayar
        foreach ($all as $m) {
            [$m->status, $m->active_until] = MemberStatus::resolve(
                (bool) $m->is_active,
                $m->lastTransaction ? $m->lastTransaction->date->format('Y-m-d') : null,
                $m->lastTransaction->type ?? null,
                $todayStr
            );
        }

        $dupNames = $all->groupBy(fn ($m) => mb_strtolower($m->name))->filter(fn ($g) => $g->count() > 1)->keys()->all();

        $stats = [
            'total'    => $all->count(),
            'active'   => $all->where('status', MemberStatus::AKTIF)->count(),
            'done'     => $all->where('status', MemberStatus::SELESAI)->count(),
            'paid'     => $all->filter(fn ($m) => $m->transactions_max_date && substr($m->transactions_max_date, 0, 7) === $thisMonth)->count(),
            'no_trans' => $all->filter(fn ($m) => ! $m->transactions_max_date)->count(),
        ];

        // ----- filter -----
        $search = trim((string) $request->query('q', ''));
        $pt     = $request->query('pt');
        $status = $request->query('status');
        $jenis  = $request->query('jenis');
        $bayar  = $request->query('bayar');

        $filtered = $all->filter(function ($m) use ($search, $pt, $status, $jenis, $bayar, $today, $thisMonth) {
            if ($search !== '' && stripos($m->name . ' ' . $m->phone, $search) === false) {
                return false;
            }
            if ($pt && (string) $m->trainer_id !== (string) $pt) {
                return false;
            }
            if ($status && isset(MemberStatus::LABELS[$status]) && $m->status !== $status) {
                return false;
            }
            if ($jenis && isset(TransactionController::GROUPS[$jenis])) {
                $type = $m->lastTransaction->type ?? null;
                if (! $type || ! isset(TransactionController::GROUPS[$jenis]['types'][$type])) {
                    return false;
                }
            }
            if ($bayar) {
                $last = $m->transactions_max_date ? Carbon::parse($m->transactions_max_date) : null;
                $ok = match ($bayar) {
                    'bulan_ini' => $last && $last->format('Y-m') === $thisMonth,
                    'lama'      => $last && $last->lt($today->copy()->subDays(90)),
                    'belum'     => ! $last,
                    default     => true,
                };
                if (! $ok) {
                    return false;
                }
            }

            return true;
        })->sortBy(fn ($m) => mb_strtolower($m->name) . '|' . str_pad((string) $m->id, 10, '0', STR_PAD_LEFT))->values();

        // Halaman: hanya baris halaman ini yang dirender ke browser
        $page    = max(1, (int) $request->query('page', 1));
        $members = (new LengthAwarePaginator(
            $filtered->forPage($page, Fmt::PER_PAGE)->values(),
            $filtered->count(),
            Fmt::PER_PAGE,
            $page,
            ['path' => $request->url()]
        ))->withQueryString();

        return view('member.index', [
            'members'  => $members,
            'stats'    => $stats,
            'trainers' => Trainer::orderBy('name')->get(),
            'filters'  => compact('search', 'pt', 'status', 'jenis', 'bayar'),
            'filtered' => $search !== '' || $pt || $status || $jenis || $bayar,
            'groups'   => TransactionController::GROUPS,
            'dupNames' => $dupNames,
        ]);
    }

    public function store(Request $request)
    {
        $v = $this->validated($request);
        $this->assertNameFree($v['name']);

        Member::create($v + ['joined_at' => now()->toDateString(), 'is_active' => true]);

        return redirect()->route('member.index')->with('ok', 'Member ' . $v['name'] . ' ditambahkan.');
    }

    public function show(Member $member)
    {
        $member->load('trainer');

        $last = $member->transactions()->orderByDesc('date')->orderByDesc('id')->first();
        [$status, $until] = MemberStatus::resolve(
            (bool) $member->is_active,
            $last ? $last->date->format('Y-m-d') : null,
            $last->type ?? null,
            Carbon::today()->toDateString()
        );

        return view('member.show', [
            'member'       => $member,
            'status'       => $status,
            'activeUntil'  => $until,
            'last'         => $last,
            'count'        => $member->transactions()->count(),
            'total'        => (int) $member->transactions()->sum('amount'),
            'transactions' => $member->transactions()->with('trainer')->orderByDesc('date')->orderByDesc('id')
                ->paginate(Fmt::PER_PAGE)->withQueryString(),
        ]);
    }

    public function edit(Member $member)
    {
        return view('member.edit', [
            'member'   => $member,
            'trainers' => Trainer::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Member $member)
    {
        $v = $this->validated($request);
        $this->assertNameFree($v['name'], $member->id);

        $data = $v + [
            'is_active' => $request->boolean('is_active'),
            'joined_at' => $request->input('joined_at') ?: $member->joined_at,
        ];
        $request->validate(['joined_at' => ['nullable', 'date']]);

        $member->update($data);

        // Nama di riwayat transaksi ikut diperbarui supaya konsisten dengan data member
        $member->transactions()->update(['client_name' => $v['name']]);

        return redirect()->route('member.show', $member)->with('ok', 'Data member diperbarui.');
    }

    public function destroy(Member $member)
    {
        if ($member->transactions()->exists()) {
            return back()->withErrors(['member' => 'Member yang punya riwayat transaksi tidak bisa dihapus. Nonaktifkan saja lewat tombol edit.']);
        }

        $member->delete();

        return redirect()->route('member.index')->with('ok', 'Member dihapus.');
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'phone'      => ['nullable', 'string', 'max:30'],
            'trainer_id' => ['nullable', 'exists:trainers,id'],
            'note'       => ['nullable', 'string', 'max:255'],
        ]);
        $v['name'] = trim(preg_replace('/\s+/', ' ', $v['name']));

        return $v;
    }

    /** Nama member harus unik (tanpa beda huruf besar/kecil). Orang berbeda dengan nama sama: beri pembeda, mis. "Riski B." */
    private function assertNameFree(string $name, ?int $exceptId = null): void
    {
        $q = Member::byName($name);
        if ($exceptId) {
            $q->where('id', '!=', $exceptId);
        }

        if ($q->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama "' . $name . '" sudah dipakai member lain. Kalau ini orang yang berbeda, tambahkan pembeda pada nama, misalnya "' . $name . ' B." atau "' . $name . ' (Bekasi)".',
            ]);
        }
    }
}
