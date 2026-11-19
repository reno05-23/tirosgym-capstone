@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Pengeluaran')

@section('content')
<div class="page-head">
    <div>
        <h1>Pengeluaran</h1>
        <div class="sub">Rekap pengeluaran Tiro's Gym · {{ Fmt::monthLabel($ym) }}</div>
    </div>
    @include('partials.month', ['ym' => $ym])
</div>

<div class="card mb-3">
    <div class="panel-head"><div class="t">Catat pengeluaran</div></div>
    <div class="card-body pt-3">
        @include('pengeluaran._form', ['expense' => null])
        <div class="form-text mt-2">Kategori <b>Perawatan alat</b> dan <b>Listrik</b> mengurangi saldo dana perawatan dan listrik di Rekap.</div>
    </div>
</div>

<div class="card">
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead>
                <tr><th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th class="text-end">Nominal</th><th class="no-print"></th></tr>
            </thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->date->format('d/m/Y') }}</td>
                    <td class="fw-semibold">{{ $r->description }}</td>
                    <td><span class="pill">{{ \App\Models\Expense::CATEGORIES[$r->category] ?? $r->category }}</span></td>
                    <td class="text-end fw-semibold">{{ Fmt::num($r->amount) }}</td>
                    <td class="text-end no-print" style="white-space: nowrap">
                        <a href="{{ route('pengeluaran.edit', $r->id) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $r->description }}"><i class="bi bi-pencil"></i></a>
                        @if (auth()->user()->isOwner())
                            <form action="{{ route('pengeluaran.destroy', $r->id) }}" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus pengeluaran {{ addslashes($r->description) }}?')">
                                @csrf @method('DELETE')
                                <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $r->description }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><i class="bi bi-receipt"></i><div class="t">Belum ada pengeluaran di {{ Fmt::monthLabel($ym) }}</div>Isi formulir di atas untuk mencatat pengeluaran pertama.</div></td></tr>
            @endforelse
            </tbody>
            @if ($rows->count())
                <tfoot><tr><td colspan="3">Total bulan ini</td><td class="text-end">{{ Fmt::num($totals->amount) }}</td><td class="no-print"></td></tr></tfoot>
            @endif
        </table>
    </div>
    {{ $rows->links('partials.pagination') }}
</div>
@endsection
