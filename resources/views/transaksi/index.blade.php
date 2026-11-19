@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', $cfg['title'])

@section('content')
@php
    $showType    = in_array($group, ['paket', 'harian'], true);
    $showPeriod  = $group === 'bulanan';
    $showTrainer = $cfg['trainer'] !== 'none';
    $isKeliling  = $group === 'keliling';
    $subtitle = [
        'paket'    => 'Pembayaran paket 8x, 16x, dan 20x sesi bersama PT',
        'bulanan'  => 'Pembayaran member reguler per bulan',
        'harian'   => 'Pembayaran member harian, dengan atau tanpa PT',
        'keliling' => 'Kunjungan PT ke rumah client',
    ][$group];
@endphp

<div class="page-head">
    <div>
        <h1>{{ $cfg['title'] }}</h1>
        <div class="sub">{{ $subtitle }} · {{ Fmt::monthLabel($ym) }}</div>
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
    @include('partials.rates', ['group' => $group])
@endif

<div class="card mb-3">
    <div class="panel-head"><div class="t">Catat pembayaran</div></div>
    <div class="card-body pt-3">
        @include('transaksi._form', ['tx' => null])
    </div>
</div>

@if (count($cfg['types']) > 1)
    <div class="mb-3 no-print">
        <ul class="nav nav-pills">
            <li class="nav-item">
                <a class="nav-link {{ ! $filter ? 'active' : '' }}" href="{{ route('transaksi.index', ['group' => $group, 'bulan' => $ym]) }}">Semua</a>
            </li>
            @foreach ($cfg['types'] as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $filter === $key ? 'active' : '' }}" href="{{ route('transaksi.index', ['group' => $group, 'bulan' => $ym, 'type' => $key]) }}">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama client</th>
                    @if ($showType) <th>{{ $group === 'paket' ? 'Paket' : 'Jenis' }}</th> @endif
                    @if ($showPeriod) <th>Periode</th> @endif
                    <th class="text-end">Nominal</th>
                    @if ($showTrainer) <th>PT</th> @endif
                    <th>Keterangan</th>
                    @if ($showTrainer) <th class="text-end">Bagian PT</th> @endif
                    @if ($isKeliling)
                        <th class="text-end">Tiros Mgmt</th>
                    @else
                        <th class="text-end">Gym</th>
                        <th class="text-end">Perawatan</th>
                        <th class="text-end">Listrik</th>
                    @endif
                    <th class="no-print"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->date->format('d/m/Y') }}</td>
                    <td>
                        @if ($r->member_id)
                            <a href="{{ route('member.show', $r->member_id) }}" class="text-decoration-none fw-semibold">{{ $r->client_name }}</a>
                        @else
                            {{ $r->client_name }}
                        @endif
                        @if (($r->qty ?? 1) > 1) <span class="pill ms-1">{{ $r->qty }} orang</span> @endif
                    </td>
                    @if ($showType) <td><span class="pill">{{ $r->type_label }}</span></td> @endif
                    @if ($showPeriod) <td>{{ $r->period ? Fmt::monthLabel($r->period) : '-' }}</td> @endif
                    <td class="text-end fw-semibold">{{ Fmt::num($r->amount) }}</td>
                    @if ($showTrainer) <td>{{ $r->trainer->name ?? '-' }}</td> @endif
                    <td>
                        <span class="pill {{ $r->payment_method === 'transfer' ? 'ink' : '' }}">{{ ucfirst($r->status) }} · {{ Fmt::methodLabel($r->payment_method) }}</span>
                        @if ($r->note) <span class="text-muted small ms-1">{{ $r->note }}</span> @endif
                    </td>
                    @if ($showTrainer) <td class="text-end share">{{ Fmt::num($r->trainer_share) }}</td> @endif
                    @if ($isKeliling)
                        <td class="text-end share">{{ Fmt::num($r->management_share) }}</td>
                    @else
                        <td class="text-end share">{{ Fmt::num($r->gym_share) }}</td>
                        <td class="text-end share">{{ Fmt::num($r->maintenance_share) }}</td>
                        <td class="text-end share">{{ Fmt::num($r->electricity_share) }}</td>
                    @endif
                    <td class="text-end no-print" style="white-space: nowrap">
                        <a href="{{ route('transaksi.edit', [$group, $r->id]) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $r->client_name }}"><i class="bi bi-pencil"></i></a>
                        @if (auth()->user()->isOwner())
                            <form action="{{ route('transaksi.destroy', [$group, $r->id]) }}" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus pembayaran {{ addslashes($r->client_name) }} tanggal {{ $r->date->format('d/m/Y') }}?')">
                                @csrf @method('DELETE')
                                <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $r->client_name }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="12"><div class="empty"><i class="bi bi-inbox"></i><div class="t">Belum ada data di {{ Fmt::monthLabel($ym) }}</div>Isi formulir di atas untuk mencatat pembayaran pertama.</div></td></tr>
            @endforelse
            </tbody>
            @if ($rows->count())
                <tfoot>
                    <tr>
                        <td colspan="{{ 2 + ($showType ? 1 : 0) + ($showPeriod ? 1 : 0) }}">Total bulan ini · {{ $totals->n }} transaksi</td>
                        <td class="text-end">{{ Fmt::num($totals->amount) }}</td>
                        <td colspan="{{ $showTrainer ? 2 : 1 }}"></td>
                        @if ($showTrainer) <td class="text-end">{{ Fmt::num($totals->trainer_share) }}</td> @endif
                        @if ($isKeliling)
                            <td class="text-end">{{ Fmt::num($totals->management_share) }}</td>
                        @else
                            <td class="text-end">{{ Fmt::num($totals->gym_share) }}</td>
                            <td class="text-end">{{ Fmt::num($totals->maintenance_share) }}</td>
                            <td class="text-end">{{ Fmt::num($totals->electricity_share) }}</td>
                        @endif
                        <td class="no-print"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    {{ $rows->links('partials.pagination') }}
</div>
@endsection
