@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Rekap')

@section('content')
@php
    $m = $report['members'];
    $rowsTrainer = collect($report['trainers']);
    $kotorParts = [
        ['Dana perawatan', $report['maintenance_fund']],
        ['Dana listrik', $report['electricity_fund']],
        ['Bagian gym + penjualan minum', $report['gym_income']],
        ['Gaji PT (komisi)', $report['trainer_share']],
        ['Bagian Tiros Management', $report['management_share']],
    ];
@endphp

<div class="page-head">
    <div>
        <h1>Rekap keuangan</h1>
        <div class="sub">{{ Fmt::monthLabel($ym) }}</div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @include('partials.month', ['ym' => $ym])
        <a class="btn btn-ink btn-sm no-print" href="{{ route('rekap.pdf', ['bulan' => $ym]) }}"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat stat-dark">
            <div class="stat-label">Total kotor {{ Fmt::monthLabel($ym) }}</div>
            <div class="stat-value">{{ Fmt::rp($report['income_total']) }}</div>
            <div class="stat-note">Semua pemasukan, sebelum dikurangi apa pun</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat">
            <div class="stat-label">Gaji PT + insentif · Pengeluaran</div>
            <div class="stat-value">− {{ Fmt::rp($report['salary_total'] + $report['expense_total']) }}</div>
            <div class="stat-note">Gaji {{ Fmt::rp($report['salary_total']) }} · pengeluaran {{ Fmt::rp($report['expense_total']) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat">
            <div class="stat-label">Total bersih {{ Fmt::monthLabel($ym) }}</div>
            <div class="stat-value" @if ($report['net'] < 0) style="color: var(--bad)" @endif>{{ Fmt::rp($report['net']) }}</div>
            <div class="stat-note">Kotor − gaji − pengeluaran</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="panel-head"><div class="t">Rincian total kotor</div></div>
            <div class="panel-pad">
                @foreach ($kotorParts as [$label, $val])
                    <div class="kv"><span class="k">{{ $label }}</span><span class="v">{{ Fmt::rp($val) }}</span></div>
                @endforeach
                <div class="kv"><span class="k fw-semibold text-dark">Total kotor</span><span class="v">{{ Fmt::rp($report['income_total']) }}</span></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="row g-3 h-100">
            <div class="col-12">
                <div class="card h-100">
                    <div class="panel-head"><div class="t">Biaya perawatan alat</div></div>
                    <div class="panel-pad">
                        <div class="kv"><span class="k">Dana masuk dari pembayaran</span><span class="v">{{ Fmt::rp($report['maintenance_fund']) }}</span></div>
                        <div class="kv"><span class="k">Pengeluaran perawatan</span><span class="v">− {{ Fmt::rp($report['maintenance_spent']) }}</span></div>
                        <div class="kv"><span class="k fw-semibold text-dark">Saldo</span><span class="v" @if ($report['maintenance_balance'] < 0) style="color: var(--bad)" @endif>{{ Fmt::rp($report['maintenance_balance']) }}</span></div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card h-100">
                    <div class="panel-head"><div class="t">Biaya listrik</div></div>
                    <div class="panel-pad">
                        <div class="kv"><span class="k">Dana masuk dari pembayaran</span><span class="v">{{ Fmt::rp($report['electricity_fund']) }}</span></div>
                        <div class="kv"><span class="k">Pengeluaran listrik</span><span class="v">− {{ Fmt::rp($report['electricity_spent']) }}</span></div>
                        <div class="kv"><span class="k fw-semibold text-dark">Saldo</span><span class="v" @if ($report['electricity_balance'] < 0) style="color: var(--bad)" @endif>{{ Fmt::rp($report['electricity_balance']) }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="panel-head"><div class="t">Rekap gaji PT</div></div>
            <div class="table-responsive pt-2">
                <table class="table">
                    <thead><tr><th>PT</th><th class="text-end">Komisi</th><th class="text-end">Insentif</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @forelse ($report['trainers'] as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['trainer']->name }}</td>
                            <td class="text-end">{{ Fmt::num($row['total'] - $row['insentif']) }}</td>
                            <td class="text-end">{{ Fmt::num($row['insentif']) }}</td>
                            <td class="text-end fw-semibold">{{ Fmt::rp($row['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">Belum ada PT.</div></td></tr>
                    @endforelse
                    </tbody>
                    <tfoot><tr><td>Total gaji</td><td class="text-end">{{ Fmt::num($rowsTrainer->sum('total') - $rowsTrainer->sum('insentif')) }}</td><td class="text-end">{{ Fmt::num($rowsTrainer->sum('insentif')) }}</td><td class="text-end">{{ Fmt::rp($report['salary_total']) }}</td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Rekap member</div>
                    <div class="panel-sub">{{ Fmt::monthLabel($ym) }}</div>
                </div>
                <a href="{{ route('member.index') }}" class="icon-btn" title="Buka Data Member" aria-label="Buka Data Member"><i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="panel-pad">
                <div class="mini-stats mb-3">
                    <div><div class="n">{{ $m['total'] }}</div><div class="l">Total member</div></div>
                    <div><div class="n">{{ $m['active'] }}</div><div class="l">Bayar bulan ini</div></div>
                    <div><div class="n">{{ $m['new'] }}</div><div class="l">Member baru</div></div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Jenis</th><th class="text-end">Member</th><th class="text-end">Transaksi</th><th class="text-end">Nominal</th></tr></thead>
                    <tbody>
                    @foreach (\App\Models\Transaction::TYPE_LABELS as $type => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="text-end">{{ $m['by_type'][$type]['members'] }}</td>
                            <td class="text-end">{{ $m['by_type'][$type]['transactions'] }}</td>
                            <td class="text-end">{{ Fmt::num($m['by_type'][$type]['amount']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="panel-head">
        <div>
            <div class="t">Client per PT</div>
            <div class="panel-sub">Jumlah client berbeda yang ditangani tiap PT di {{ Fmt::monthLabel($ym) }}</div>
        </div>
    </div>
    <div class="table-responsive pt-2">
        <table class="table">
            <thead><tr><th>PT</th><th class="text-end">Client</th><th class="text-end">Transaksi</th><th class="text-end">Pemasukan dibawa</th></tr></thead>
            <tbody>
            @forelse ($report['trainers'] as $row)
                <tr>
                    <td class="fw-semibold">{{ $row['trainer']->name }}</td>
                    <td class="text-end">{{ $row['clients'] }}</td>
                    <td class="text-end">{{ $row['transactions'] }}</td>
                    <td class="text-end">{{ Fmt::num($row['revenue']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty">Belum ada PT.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="panel-head"><div class="t">Ringkasan tahun {{ $year }}</div></div>
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead>
                <tr><th>Bulan</th><th class="text-end">Total kotor</th><th class="text-end">Gaji PT</th><th class="text-end">Pengeluaran</th><th class="text-end">Total bersih</th><th class="text-end">Member bayar</th></tr>
            </thead>
            <tbody>
            @foreach ($months as $mo)
                <tr class="{{ $mo['ym'] === $ym ? 'table-warning' : '' }}">
                    <td><a href="{{ route('rekap.index', ['bulan' => $mo['ym']]) }}" class="text-decoration-none fw-semibold">{{ Fmt::monthLabel($mo['ym']) }}</a></td>
                    <td class="text-end">{{ Fmt::num($mo['income_total']) }}</td>
                    <td class="text-end">{{ Fmt::num($mo['salary_total']) }}</td>
                    <td class="text-end">{{ Fmt::num($mo['expense_total']) }}</td>
                    <td class="text-end fw-semibold" @if ($mo['net'] < 0) style="color: var(--bad)" @endif>{{ Fmt::num($mo['net']) }}</td>
                    <td class="text-end">{{ $mo['members']['active'] }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total {{ $year }}</td>
                    <td class="text-end">{{ Fmt::num(collect($months)->sum('income_total')) }}</td>
                    <td class="text-end">{{ Fmt::num(collect($months)->sum('salary_total')) }}</td>
                    <td class="text-end">{{ Fmt::num(collect($months)->sum('expense_total')) }}</td>
                    <td class="text-end">{{ Fmt::num(collect($months)->sum('net')) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
