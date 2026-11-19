@extends('layouts.app')
@use('App\Support\ActivityLabels')
@section('title', 'Log Aktivitas')

@section('content')
<div class="page-head">
    <div>
        <h1>Log Aktivitas</h1>
        <div class="sub">Siapa mengubah apa, dan kapan</div>
    </div>
</div>

<form method="get" action="{{ route('log.index') }}" class="card card-body mb-3 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="l-user">Pengguna</label>
            <select id="l-user" name="user" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) $filters['user'] === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
                <option value="tamu" @selected($filters['user'] === 'tamu')>Belum login / gagal login</option>
            </select>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="l-aksi">Aksi</label>
            <select id="l-aksi" name="aksi" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach (ActivityLabels::ACTIONS as $k => $label)
                    <option value="{{ $k }}" @selected($filters['aksi'] === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="l-dari">Dari tanggal</label>
            <input id="l-dari" type="date" name="dari" value="{{ $filters['dari'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="l-sampai">Sampai tanggal</label>
            <input id="l-sampai" type="date" name="sampai" value="{{ $filters['sampai'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-ink btn-sm px-4">Terapkan</button>
            @if ($filtered)
                <a href="{{ route('log.index') }}" class="btn btn-soft btn-sm px-3">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Data</th><th>Keterangan</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td style="white-space: nowrap">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                    <td class="fw-semibold">{{ $l->user_name }}</td>
                    <td><span class="pill {{ ActivityLabels::PILLS[$l->action] ?? '' }}">{{ ActivityLabels::ACTIONS[$l->action] ?? $l->action }}</span></td>
                    <td>{{ $l->subject }}</td>
                    <td>{{ $l->description }}</td>
                    <td class="text-muted small">{{ $l->ip ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">
                    <div class="empty"><i class="bi bi-clock-history"></i>
                        <div class="t">{{ $filtered ? 'Tidak ada log yang cocok' : 'Belum ada aktivitas tercatat' }}</div>
                        {{ $filtered ? 'Coba ubah atau reset filter.' : 'Aktivitas muncul di sini setelah ada yang login atau mengubah data.' }}
                    </div>
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('partials.pagination') }}
</div>
@endsection
