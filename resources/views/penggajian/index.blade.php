@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Penggajian')

@section('content')
@php $rows = collect($report['trainers']); @endphp

<div class="page-head">
    <div>
        <h1>Penggajian</h1>
        <div class="sub">Pembagian gaji PT · {{ Fmt::monthLabel($ym) }} · dihitung otomatis dari transaksi yang punya PT</div>
    </div>
    @include('partials.month', ['ym' => $ym])
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="panel-head"><div class="t">Ringkasan gaji per PT</div></div>
            <div class="table-responsive pt-2">
                <table class="table">
                    <thead>
                        <tr>
                            <th>PT</th>
                            <th class="text-end">Paket sesi</th>
                            <th class="text-end">Harian</th>
                            <th class="text-end">Keliling</th>
                            <th class="text-end">Insentif</th>
                            <th class="text-end">Total gaji</th>
                            <th class="text-center" style="width:90px">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($report['trainers'] as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['trainer']->name }}</td>
                            <td class="text-end">{{ Fmt::num($row['paket']) }}</td>
                            <td class="text-end">{{ Fmt::num($row['harian']) }}</td>
                            <td class="text-end">{{ Fmt::num($row['keliling']) }}</td>
                            <td class="text-end">{{ Fmt::num($row['insentif']) }}</td>
                            <td class="text-end fw-semibold">{{ Fmt::rp($row['total']) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-3 no-print"
                                        data-bs-toggle="modal" data-bs-target="#detailPt{{ $row['trainer']->id }}">Detail</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><i class="bi bi-person-badge"></i><div class="t">Belum ada PT</div>Tambahkan PT di menu Data PT.</div></td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="text-end">{{ Fmt::num($rows->sum('paket')) }}</td>
                            <td class="text-end">{{ Fmt::num($rows->sum('harian')) }}</td>
                            <td class="text-end">{{ Fmt::num($rows->sum('keliling')) }}</td>
                            <td class="text-end">{{ Fmt::num($rows->sum('insentif')) }}</td>
                            <td class="text-end">{{ Fmt::rp($report['salary_total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Insentif</div>
                    <div class="panel-sub">{{ Fmt::monthLabel($ym) }}</div>
                </div>
            </div>
            <div class="card-body pt-3">
                <form method="post" action="{{ route('penggajian.insentif') }}">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $ym }}">
                    @foreach ($trainers as $t)
                        <div class="mb-2">
                            <label class="form-label" for="inc-{{ $t->id }}">{{ $t->name }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Rp</span>
                                <input id="inc-{{ $t->id }}" type="number" min="0" name="incentive[{{ $t->id }}]" class="form-control"
                                       value="{{ old('incentive.' . $t->id, $incentives[$t->id] ?? 0) }}">
                            </div>
                        </div>
                    @endforeach
                    <button class="btn btn-ink btn-sm px-4 mt-2">Simpan insentif</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="panel-head">
        <div class="t">Rincian bagian PT per transaksi</div>
        <form method="get" class="d-flex gap-2 no-print">
            <input type="hidden" name="bulan" value="{{ $ym }}">
            <select name="pt" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter PT">
                <option value="">Semua PT</option>
                @foreach ($report['trainers'] as $row)
                    <option value="{{ $row['trainer']->id }}" @selected($ptId === $row['trainer']->id)>{{ $row['trainer']->name }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead>
                <tr><th>Tanggal</th><th>Sumber</th><th>Nama client</th><th class="text-end">Pemasukan</th><th>PT</th><th class="text-end">Gaji PT</th></tr>
            </thead>
            <tbody>
            @forelse ($details as $r)
                <tr>
                    <td>{{ $r->date->format('d/m/Y') }}</td>
                    <td><span class="pill">{{ $r->type_label }}</span></td>
                    <td>{{ $r->client_name }}</td>
                    <td class="text-end">{{ Fmt::num($r->amount) }}</td>
                    <td>{{ $r->trainer->name ?? '-' }}</td>
                    <td class="text-end fw-semibold">{{ Fmt::num($r->trainer_share) }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><i class="bi bi-wallet2"></i><div class="t">Belum ada transaksi dengan PT</div>Gaji muncul otomatis begitu pembayaran paket, harian Gym + PT, atau keliling dicatat.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $details->links('partials.pagination') }}
</div>
@foreach ($report['trainers'] as $row)
    <div class="modal fade" id="detailPt{{ $row['trainer']->id }}" tabindex="-1"
         aria-labelledby="detailPtLabel{{ $row['trainer']->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="detailPtLabel{{ $row['trainer']->id }}">{{ $row['trainer']->name }}</h5>
                        <div class="text-muted small">Asal gaji - {{ Fmt::monthLabel($ym) }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if (empty($row['breakdown']) && $row['insentif'] === 0)
                        <div class="text-muted">Belum ada transaksi atau insentif untuk PT ini di bulan ini.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Sumber</th>
                                        <th class="text-end">Client</th>
                                        <th class="text-end">Transaksi</th>
                                        <th class="text-end">Gaji</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach ($row['breakdown'] as $b)
                                    <tr>
                                        <td>{{ $b['label'] }}</td>
                                        <td class="text-end">{{ $b['clients'] }} orang</td>
                                        <td class="text-end">{{ $b['transaksi'] }}x</td>
                                        <td class="text-end">{{ Fmt::num($b['gaji']) }}</td>
                                    </tr>
                                @endforeach
                                @if ($row['insentif'] > 0)
                                    <tr>
                                        <td>Insentif</td><td></td><td></td>
                                        <td class="text-end">{{ Fmt::num($row['insentif']) }}</td>
                                    </tr>
                                @endif
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3">Total gaji</td>
                                        <td class="text-end fw-semibold">{{ Fmt::rp($row['total']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection
