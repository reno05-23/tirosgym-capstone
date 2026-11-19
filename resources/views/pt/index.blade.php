@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Data PT')

@section('content')
<div class="page-head">
    <div>
        <h1>Data PT</h1>
        <div class="sub">Personal trainer Tiro's Gym · performa {{ Fmt::monthLabel($ym) }}</div>
    </div>
    @include('partials.month', ['ym' => $ym])
</div>

<div class="card mb-3">
    <div class="panel-head"><div class="t">Tambah PT baru</div></div>
    <div class="card-body pt-3">
        <form method="post" action="{{ route('pt.store') }}">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="pt-name">Nama PT</label>
                    <input id="pt-name" type="text" name="name" class="form-control form-control-sm" maxlength="50" required value="{{ old('name') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="pt-phone">No. HP (opsional)</label>
                    <input id="pt-phone" type="text" name="phone" class="form-control form-control-sm" maxlength="30" value="{{ old('phone') }}">
                </div>
                <div class="col-md-auto"><button class="btn btn-ink btn-sm px-4">Simpan PT</button></div>
            </div>
            <div class="form-text mt-2">PT baru langsung muncul di pilihan PT pada menu pembayaran.</div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>PT</th><th>No. HP</th><th>Status</th><th class="text-end">Member utama</th>
                    <th class="text-end">Client bulan ini</th><th class="text-end">Transaksi</th><th class="text-end">Komisi + insentif</th><th class="no-print"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($trainers as $t)
                @php $s = $stats[$t->id] ?? null; @endphp
                <tr>
                    <td>
                        <span class="d-flex align-items-center gap-2">
                            <span class="avatar">{{ Fmt::initials($t->name) }}</span>
                            <span class="fw-semibold {{ $t->is_active ? '' : 'text-muted' }}">{{ $t->name }}</span>
                        </span>
                    </td>
                    <td>{{ $t->phone ?: '-' }}</td>
                    <td><span class="pill {{ $t->is_active ? 'ok' : 'off' }}">{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-end">{{ $t->members_count }}</td>
                    <td class="text-end">{{ $s['clients'] ?? 0 }}</td>
                    <td class="text-end">{{ $s['transactions'] ?? 0 }}</td>
                    <td class="text-end fw-semibold">{{ Fmt::rp($s['total'] ?? 0) }}</td>
                    <td class="text-end no-print" style="white-space: nowrap">
                        <a href="{{ route('pt.edit', $t->id) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $t->name }}"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="{{ route('pt.toggle', $t->id) }}" class="d-inline"
                              @if ($t->is_active) onsubmit="return confirm('Nonaktifkan {{ addslashes($t->name) }}? Riwayat gajinya tetap tersimpan.')" @endif>
                            @csrf @method('PATCH')
                            <button class="icon-btn {{ $t->is_active ? 'danger' : '' }}" title="{{ $t->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $t->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $t->name }}">
                                <i class="bi {{ $t->is_active ? 'bi-person-dash' : 'bi-person-check' }}"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty"><i class="bi bi-person-badge"></i><div class="t">Belum ada PT</div>Tambahkan PT pertama lewat formulir di atas.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
