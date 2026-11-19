@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', $member->name)

@section('content')

<div class="page-head">
    <div class="d-flex align-items-center gap-3">
        <span class="avatar" style="width: 52px; height: 52px; font-size: 18px">{{ Fmt::initials($member->name) }}</span>
        <div>
            <h1>{{ $member->name }}</h1>
            <div class="sub">
                <span class="pill {{ \App\Support\MemberStatus::PILLS[$status] }}">{{ \App\Support\MemberStatus::LABELS[$status] }}</span>
                @if ($activeUntil && in_array($status, ['aktif', 'selesai'], true))
                    <span class="ms-1">{{ $status === 'aktif' ? 'Aktif sampai' : 'Berakhir' }} {{ \Carbon\Carbon::parse($activeUntil)->format('d/m/Y') }}</span>
                @endif
                @if ($member->joined_at) <span class="ms-1">Bergabung {{ $member->joined_at->format('d/m/Y') }}</span> @endif
                <span class="ms-1">ID #{{ $member->id }}</span>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('member.index') }}" class="btn btn-soft btn-sm">Kembali</a>
        <a href="{{ route('member.edit', $member->id) }}" class="btn btn-ink btn-sm"><i class="bi bi-pencil"></i> Edit member</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="panel-head"><div class="t">Profil</div></div>
            <div class="panel-pad">
                <div class="kv"><span class="k">No. HP</span><span class="v">{{ $member->phone ?: '-' }}</span></div>
                <div class="kv"><span class="k">PT utama</span><span class="v">{{ $member->trainer->name ?? '-' }}</span></div>
                <div class="kv"><span class="k">Catatan</span><span class="v">{{ $member->note ?: '-' }}</span></div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-3 h-100">
            <div class="col-sm-4"><div class="stat"><div class="stat-label">Total pembayaran</div><div class="stat-value">{{ Fmt::rp($total) }}</div></div></div>
            <div class="col-sm-4"><div class="stat"><div class="stat-label">Jumlah transaksi</div><div class="stat-value">{{ $count }}</div></div></div>
            <div class="col-sm-4"><div class="stat"><div class="stat-label">Bayar terakhir</div><div class="stat-value" style="font-size: 22px">{{ $last ? Fmt::ago($last->date->format('Y-m-d')) : 'belum pernah' }}</div></div></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="panel-head"><div class="t">Detail transaksi</div></div>
    <div class="table-responsive mt-2">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Tanggal</th><th>Jenis</th><th>PT</th><th>Bayar</th><th>Keterangan</th><th class="text-end">Nominal</th>
                    @if (auth()->user()->isOwner())
                        <th class="text-end">Bagian PT</th><th class="text-end">Gym</th><th class="text-end">Perawatan</th><th class="text-end">Listrik</th><th class="text-end">Tiros Mgmt</th>
                    @endif
                </tr>
            </thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td>{{ $t->date->format('d/m/Y') }}</td>
                    <td><span class="pill">{{ $t->type_label }}</span> @if ($t->period) <span class="text-muted small">{{ Fmt::monthLabel($t->period) }}</span> @endif</td>
                    <td>{{ $t->trainer->name ?? '-' }}</td>
                    <td><span class="pill {{ $t->payment_method === 'transfer' ? 'ink' : '' }}">{{ Fmt::methodLabel($t->payment_method) }}</span></td>
                    <td>{{ $t->note ?: '-' }}</td>
                    <td class="text-end fw-semibold">{{ Fmt::rp($t->amount) }}</td>
                    @if (auth()->user()->isOwner())
                        <td class="text-end share">{{ Fmt::num($t->trainer_share) }}</td>
                        <td class="text-end share">{{ Fmt::num($t->gym_share) }}</td>
                        <td class="text-end share">{{ Fmt::num($t->maintenance_share) }}</td>
                        <td class="text-end share">{{ Fmt::num($t->electricity_share) }}</td>
                        <td class="text-end share">{{ Fmt::num($t->management_share) }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="11"><div class="empty"><i class="bi bi-receipt"></i><div class="t">Belum ada pembayaran</div>Catat pembayaran lewat menu Paket Sesi, Regular Bulanan, atau Member Harian.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links('partials.pagination') }}
</div>
@endsection
