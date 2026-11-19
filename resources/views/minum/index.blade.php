@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Penjualan Minum')

@section('content')
<div class="page-head">
    <div>
        <h1>Penjualan Minum</h1>
        <div class="sub">Pemasukan penjualan air minum · {{ Fmt::monthLabel($ym) }}</div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @if (auth()->user()->isOwner())
            <button class="btn btn-soft btn-sm no-print" type="button" data-bs-toggle="collapse" data-bs-target="#rates" aria-controls="rates">
                <i class="bi bi-sliders2"></i> Atur tarif
            </button>
        @endif
        @include('partials.month', ['ym' => $ym])
    </div>
</div>

@if (auth()->user()->isOwner())
    @include('partials.rates', ['group' => 'minum'])
@endif

<div class="card mb-3">
    <div class="panel-head"><div class="t">Catat penjualan</div></div>
    <div class="card-body pt-3">@include('minum._form', ['sale' => null])</div>
</div>

<div class="card">
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Tanggal</th><th>Ukuran</th><th>Jenis barang</th>
                    <th class="text-end">Jumlah</th><th class="text-end">Harga</th><th class="text-end">Total harga</th>
                    <th class="no-print"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->date->format('d/m/Y') }}</td>
                    <td class="fw-semibold">{{ $r->item_name }}</td>
                    <td>@if ($r->category) <span class="pill">{{ $r->category }}</span> @endif</td>
                    <td class="text-end">{{ $r->qty }}</td>
                    <td class="text-end">{{ Fmt::num($r->price) }}</td>
                    <td class="text-end fw-semibold">{{ Fmt::num($r->total) }}</td>
                    <td class="text-end no-print" style="white-space: nowrap">
                        <a href="{{ route('minum.edit', $r->id) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $r->item_name }}"><i class="bi bi-pencil"></i></a>
                        @if (auth()->user()->isOwner())
                            <form action="{{ route('minum.destroy', $r->id) }}" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus penjualan {{ addslashes($r->item_name) }} tanggal {{ $r->date->format('d/m/Y') }}?')">
                                @csrf @method('DELETE')
                                <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $r->item_name }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><i class="bi bi-cup-straw"></i><div class="t">Belum ada penjualan di {{ Fmt::monthLabel($ym) }}</div>Isi formulir di atas untuk mencatat penjualan pertama.</div></td></tr>
            @endforelse
            </tbody>
            @if ($rows->count())
                <tfoot>
                    <tr>
                        <td colspan="3">Total bulan ini</td>
                        <td class="text-end">{{ $totals->qty }}</td>
                        <td></td>
                        <td class="text-end">{{ Fmt::num($totals->total) }}</td>
                        <td class="no-print"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    {{ $rows->links('partials.pagination') }}
</div>
@endsection
