@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Data Member')

@section('content')
<div class="page-head">
    <div>
        <h1>Data Member</h1>
        <div class="sub">Semua member Tiro's Gym. Nama dari menu pembayaran otomatis masuk ke sini.</div>
    </div>
    <button class="btn btn-ink btn-sm no-print" type="button" data-bs-toggle="collapse" data-bs-target="#add-member" aria-controls="add-member">
        <i class="bi bi-plus-lg"></i> Tambah member
    </button>
</div>

<div id="add-member" class="collapse {{ $errors->has('name') || $errors->has('phone') ? 'show' : '' }} mb-3 no-print">
    <form method="post" action="{{ route('member.store') }}" class="rates-panel">
        @csrf
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="m-name">Nama member</label>
                <input id="m-name" type="text" name="name" class="form-control form-control-sm" maxlength="100" required value="{{ old('name') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="m-phone">No. HP (opsional)</label>
                <input id="m-phone" type="text" name="phone" class="form-control form-control-sm" maxlength="30" value="{{ old('phone') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="m-pt">PT utama (opsional)</label>
                <select id="m-pt" name="trainer_id" class="form-select form-select-sm">
                    <option value="">Belum ada</option>
                    @foreach ($trainers->where('is_active', true) as $t)
                        <option value="{{ $t->id }}" @selected((string) old('trainer_id') === (string) $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-ink btn-sm w-100">Simpan member</button></div>
        </div>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-label">Total member</div><div class="stat-value">{{ $stats['total'] }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-label">Aktif (masa aktif berjalan)</div><div class="stat-value">{{ $stats['active'] }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-label">Sudah bayar bulan ini</div><div class="stat-value">{{ $stats['paid'] }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="stat"><div class="stat-label">Belum pernah bayar</div><div class="stat-value">{{ $stats['no_trans'] }}</div></div></div>
</div>

<form method="get" class="filters mb-3 no-print" role="search" aria-label="Filter member">
    <div class="search">
        <i class="bi bi-search"></i>
        <input type="search" name="q" class="form-control form-control-sm" placeholder="Cari nama atau no. HP" value="{{ $filters['search'] }}" aria-label="Cari member">
    </div>
    <select name="jenis" class="form-select form-select-sm" style="width: auto" aria-label="Jenis terakhir" onchange="this.form.submit()">
        <option value="">Semua jenis</option>
        @foreach ($groups as $key => $g)
            <option value="{{ $key }}" @selected($filters['jenis'] === $key)>{{ $g['title'] }}</option>
        @endforeach
    </select>
    <select name="pt" class="form-select form-select-sm" style="width: auto" aria-label="PT utama" onchange="this.form.submit()">
        <option value="">Semua PT</option>
        @foreach ($trainers as $t)
            <option value="{{ $t->id }}" @selected((string) $filters['pt'] === (string) $t->id)>{{ $t->name }}</option>
        @endforeach
    </select>
    <select name="bayar" class="form-select form-select-sm" style="width: auto" aria-label="Pembayaran terakhir" onchange="this.form.submit()">
        <option value="">Semua pembayaran</option>
        <option value="bulan_ini" @selected($filters['bayar'] === 'bulan_ini')>Bayar bulan ini</option>
        <option value="lama" @selected($filters['bayar'] === 'lama')>Lebih dari 90 hari lalu</option>
        <option value="belum" @selected($filters['bayar'] === 'belum')>Belum pernah bayar</option>
    </select>
    <select name="status" class="form-select form-select-sm" style="width: auto" aria-label="Status" onchange="this.form.submit()">
        <option value="">Semua status</option>
        <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
        <option value="selesai" @selected($filters['status'] === 'selesai')>Selesai (masa aktif habis)</option>
        <option value="belum" @selected($filters['status'] === 'belum')>Belum bayar</option>
        <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif (manual)</option>
    </select>
    <button class="btn btn-soft btn-sm">Terapkan</button>
    @if ($filtered)
        <a href="{{ route('member.index') }}" class="btn btn-soft btn-sm">Hapus filter</a>
    @endif
</form>

<div class="card">
    <div class="panel-head pb-0">
        <div class="panel-sub">{{ $members->total() }} member{{ $filtered ? ' sesuai filter' : '' }}</div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Member</th><th>No. HP</th><th>PT utama</th><th>Jenis terakhir</th>
                    <th>Bayar terakhir</th><th class="text-end">Transaksi</th><th class="text-end">Total bayar</th><th>Status</th><th class="no-print"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($members as $m)
                <tr>
                    <td>
                        <a href="{{ route('member.show', $m->id) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                            <span class="avatar">{{ Fmt::initials($m->name) }}</span>
                            <span class="fw-semibold">{{ $m->name }}</span>
                            @if (in_array(mb_strtolower($m->name), $dupNames, true))
                                <span class="pill" title="Ada member lain dengan nama yang sama. Edit salah satunya supaya namanya unik.">Nama kembar #{{ $m->id }}</span>
                            @endif
                        </a>
                    </td>
                    <td>{{ $m->phone ?: '-' }}</td>
                    <td>{{ $m->trainer->name ?? '-' }}</td>
                    <td>@if ($m->lastTransaction) <span class="pill">{{ $m->lastTransaction->type_label }}</span> @else - @endif</td>
                    <td>
                        @if ($m->transactions_max_date)
                            {{ Fmt::ago($m->transactions_max_date) }}
                        @else
                            <span class="text-muted">belum pernah</span>
                        @endif
                    </td>
                    <td class="text-end">{{ $m->transactions_count }}</td>
                    <td class="text-end fw-semibold">{{ Fmt::num($m->transactions_sum_amount ?? 0) }}</td>
                    <td>
                        <span class="pill {{ \App\Support\MemberStatus::PILLS[$m->status] }}">{{ \App\Support\MemberStatus::LABELS[$m->status] }}</span>
                        @if ($m->active_until && in_array($m->status, ['aktif', 'selesai'], true))
                            <div class="text-muted small mt-1">{{ $m->status === 'aktif' ? 'sampai' : 'berakhir' }} {{ \Carbon\Carbon::parse($m->active_until)->format('d/m/Y') }}</div>
                        @endif
                    </td>
                    <td class="text-end no-print" style="white-space: nowrap">
                        <a href="{{ route('member.show', $m->id) }}" class="icon-btn" title="Detail transaksi" aria-label="Detail transaksi {{ $m->name }}"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('member.edit', $m->id) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $m->name }}"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">
                    <div class="empty">
                        <i class="bi bi-people"></i>
                        @if ($filtered)
                            <div class="t">Tidak ada member yang cocok</div>Ubah atau hapus filter untuk melihat semua member.
                        @else
                            <div class="t">Belum ada member</div>Tambahkan member di atas, atau catat pembayaran client dan namanya masuk otomatis.
                        @endif
                    </div>
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $members->links('partials.pagination') }}
</div>
@endsection
