@extends('layouts.app')
@use('App\Support\Fmt')
@section('title', 'Dashboard')

@php
    $alloc = [
        ['Gaji PT',          $report['trainer_share'],     '#17171b'],
        ['Bagian gym',       $report['gym_income'],        '#ff5a1f'],
        ['Dana perawatan',   $report['maintenance_fund'],  '#8b8fa3'],
        ['Dana listrik',     $report['electricity_fund'],  '#c5c8d6'],
        ['Tiros Management', $report['management_share'],  '#e9d3bc'],
    ];
    $allocTotal = array_sum(array_column($alloc, 1));
    $m = $report['members'];
    $activePct = $m['total'] > 0 ? (int) round($m['active'] / $m['total'] * 100) : 0;
    $maxSalary = max(1, (int) (collect($report['trainers'])->max('total') ?? 1));
    $dailySum = array_sum($daily['values']);
    $ringLen = 2 * M_PI * 54;
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <div class="sub">Ringkasan keuangan · {{ Fmt::monthLabel($ym) }}</div>
    </div>
    @include('partials.month', ['ym' => $ym])
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="stat stat-dark">
            <div class="stat-label">Total kotor</div>
            <div class="stat-value">{{ Fmt::rp($report['income_total']) }}</div>
            <div class="stat-note">@include('partials.delta', ['cur' => $report['income_total'], 'prev' => $prev['income_total'], 'good' => 'up'])</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat">
            <div class="stat-label">Gaji PT + insentif</div>
            <div class="stat-value">{{ Fmt::rp($report['salary_total']) }}</div>
            <div class="stat-note">@include('partials.delta', ['cur' => $report['salary_total'], 'prev' => $prev['salary_total'], 'good' => 'none'])</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat">
            <div class="stat-label">Pengeluaran</div>
            <div class="stat-value">{{ Fmt::rp($report['expense_total']) }}</div>
            <div class="stat-note">@include('partials.delta', ['cur' => $report['expense_total'], 'prev' => $prev['expense_total'], 'good' => 'down'])</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat">
            <div class="stat-label">Total bersih</div>
            <div class="stat-value" @if ($report['net'] < 0) style="color: var(--bad)" @endif>{{ Fmt::rp($report['net']) }}</div>
            <div class="stat-note">@include('partials.delta', ['cur' => $report['net'], 'prev' => $prev['net'], 'good' => 'up'])</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Pemasukan tahun {{ $year }}</div>
                    <div class="panel-sub">Total kotor per bulan · bulan terpilih berwarna oranye</div>
                </div>
                <a href="{{ route('rekap.index', ['bulan' => $ym]) }}" class="icon-btn" title="Buka rekap" aria-label="Buka rekap"><i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="panel-pad"><div class="chart-box tall"><canvas id="chartYear" aria-label="Grafik pemasukan per bulan tahun {{ $year }}" role="img"></canvas></div></div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Alokasi pemasukan</div>
                    <div class="panel-sub">Ke mana uang {{ Fmt::monthLabel($ym) }} mengalir</div>
                </div>
            </div>
            <div class="panel-pad">
                @if ($allocTotal > 0)
                    <div class="donut-wrap">
                        <canvas id="chartAlloc" aria-label="Grafik alokasi pemasukan" role="img"></canvas>
                        <div class="donut-center"><div><div class="v">{{ Fmt::rp($allocTotal) }}</div><div class="l">total kotor</div></div></div>
                    </div>
                    <ul class="legend">
                        @foreach ($alloc as [$label, $val, $color])
                            <li>
                                <span class="dot" style="background: {{ $color }}"></span>
                                <span>{{ $label }}</span>
                                <span class="amt">{{ Fmt::num($val) }}</span>
                                <span class="pct">{{ number_format($val / $allocTotal * 100, 0) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="empty"><i class="bi bi-pie-chart"></i><div class="t">Belum ada pemasukan</div>Catat pembayaran client untuk melihat alokasinya.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Pemasukan harian</div>
                    <div class="panel-sub">Transaksi client + penjualan minum, {{ Fmt::monthLabel($ym) }}</div>
                </div>
            </div>
            <div class="panel-pad">
                @if ($dailySum > 0)
                    <div class="chart-box sm"><canvas id="chartDaily" aria-label="Grafik pemasukan harian" role="img"></canvas></div>
                @else
                    <div class="chart-box sm"><div class="chart-empty">Belum ada pemasukan di bulan ini.</div></div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Member</div>
                    <div class="panel-sub">Yang membayar di {{ Fmt::monthLabel($ym) }}</div>
                </div>
                <a href="{{ route('member.index') }}" class="icon-btn" title="Buka Data Member" aria-label="Buka Data Member"><i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="panel-pad">
                <div class="d-flex align-items-center gap-4 mb-3">
                    <div class="ring" role="img" aria-label="{{ $activePct }} persen member aktif">
                        <svg width="132" height="132" viewBox="0 0 132 132">
                            <circle cx="66" cy="66" r="54" fill="none" stroke="#f4f3f7" stroke-width="14"/>
                            @if ($activePct > 0)
                                <circle cx="66" cy="66" r="54" fill="none" stroke="#17171b" stroke-width="14" stroke-linecap="round"
                                        stroke-dasharray="{{ round($ringLen * $activePct / 100, 2) }} {{ round($ringLen, 2) }}"/>
                            @endif
                        </svg>
                        <div class="v">{{ $activePct }}%</div>
                    </div>
                    <div>
                        <div style="font-weight: 600">{{ $m['active'] }} dari {{ $m['total'] }} member</div>
                        <div class="panel-sub">melakukan pembayaran bulan ini</div>
                    </div>
                </div>
                <div class="mini-stats">
                    <div><div class="n">{{ $m['total'] }}</div><div class="l">Total</div></div>
                    <div><div class="n">{{ $m['active'] }}</div><div class="l">Bayar bulan ini</div></div>
                    <div><div class="n">{{ $m['new'] }}</div><div class="l">Baru</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="panel-head"><div class="t">Transaksi terbaru</div></div>
            <div class="table-responsive mt-2">
                <table class="table table-sm">
                    <thead><tr><th>Tanggal</th><th>Nama client</th><th>Jenis</th><th>Bayar</th><th class="text-end">Nominal</th></tr></thead>
                    <tbody>
                    @forelse ($recent as $r)
                        <tr>
                            <td class="text-muted">{{ $r->date->format('d/m/Y') }}</td>
                            <td>{{ $r->client_name }}</td>
                            <td><span class="pill">{{ $r->type_label }}</span></td>
                            <td><span class="pill {{ $r->payment_method === 'transfer' ? 'ink' : '' }}">{{ Fmt::methodLabel($r->payment_method) }}</span></td>
                            <td class="text-end fw-semibold">{{ Fmt::rp($r->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><i class="bi bi-inbox"></i><div class="t">Belum ada transaksi bulan ini</div>Mulai dari menu Paket Sesi atau Regular Bulanan.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="panel-head">
                <div>
                    <div class="t">Gaji PT</div>
                    <div class="panel-sub">Komisi + insentif {{ Fmt::monthLabel($ym) }}</div>
                </div>
                <a href="{{ route('penggajian.index', ['bulan' => $ym]) }}" class="icon-btn" title="Buka penggajian" aria-label="Buka penggajian"><i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="panel-pad pt-3">
                @forelse ($report['trainers'] as $row)
                    <div class="pt-row">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-semibold">{{ $row['trainer']->name }} <span class="text-muted fw-normal">· {{ $row['clients'] }} client</span></span>
                            <span class="fw-semibold">{{ Fmt::rp($row['total']) }}</span>
                        </div>
                        <div class="meter"><span style="width: {{ round($row['total'] / $maxSalary * 100) }}%"></span></div>
                    </div>
                @empty
                    <div class="empty"><i class="bi bi-person-badge"></i><div class="t">Belum ada PT</div>Tambahkan PT di menu Data PT.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    var rp = function (v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); };
    var short = function (v) {
        if (v >= 1e6) return (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
        if (v >= 1e3) return Math.round(v / 1e3) + ' rb';
        return v;
    };
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Chart.defaults.font.family = "'Figtree', system-ui, sans-serif";
    Chart.defaults.font.size = 12.5;
    Chart.defaults.color = '#6b6b76';
    var anim = reduce ? false : { duration: 700, easing: 'easeOutQuart' };

    var tooltip = function (titleFn) {
        return {
            backgroundColor: '#17171b', titleColor: '#fff', bodyColor: '#fff', padding: 10, cornerRadius: 10,
            displayColors: false,
            callbacks: { title: titleFn || function () { return ''; }, label: function (c) { return rp(c.parsed.y !== undefined && c.parsed.y !== null ? c.parsed.y : c.parsed); } }
        };
    };

    // 1. Pemasukan per bulan
    var year = document.getElementById('chartYear');
    if (year) {
        var data = @json($yearIncome);
        var cur = {{ ((int) substr($ym, 5, 2)) - 1 }};
        new Chart(year, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{ data: data, backgroundColor: data.map(function (_, i) { return i === cur ? '#ff5a1f' : '#17171b'; }), borderRadius: 14, borderSkipped: false, maxBarThickness: 46 }]
            },
            options: {
                maintainAspectRatio: false, animation: anim,
                plugins: { legend: { display: false }, tooltip: tooltip(function (items) { return items[0].label + ' {{ $year }}'; }) },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: function (c) { return c.index === cur ? '#ff5a1f' : '#6b6b76'; }, font: function (c) { return { weight: c.index === cur ? 700 : 400 }; } } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#ecebf0' }, ticks: { callback: short, maxTicksLimit: 5 } }
                }
            }
        });
    }

    // 2. Alokasi pemasukan bulan ini
    var alloc = document.getElementById('chartAlloc');
    if (alloc) {
        var a = @json($alloc);
        new Chart(alloc, {
            type: 'doughnut',
            data: { labels: a.map(function (x) { return x[0]; }), datasets: [{ data: a.map(function (x) { return x[1]; }), backgroundColor: a.map(function (x) { return x[2]; }), borderWidth: 0, spacing: 3, borderRadius: 8 }] },
            options: {
                maintainAspectRatio: false, cutout: '74%', animation: anim,
                plugins: { legend: { display: false }, tooltip: { backgroundColor: '#17171b', padding: 10, cornerRadius: 10, displayColors: false, callbacks: { label: function (c) { return c.label + ': ' + rp(c.parsed); } } } }
            }
        });
    }

    // 3. Pemasukan harian
    var daily = document.getElementById('chartDaily');
    if (daily) {
        var d = @json($daily);
        new Chart(daily, {
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [{
                    data: d.values, borderColor: '#17171b', borderWidth: 2.5, cubicInterpolationMode: 'monotone', pointRadius: 0,
                    pointHoverRadius: 5, pointHoverBackgroundColor: '#ff5a1f', pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2, fill: true,
                    backgroundColor: function (ctx) {
                        var area = ctx.chart.chartArea;
                        if (!area) return 'rgba(23,23,27,0.06)';
                        var g = ctx.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                        g.addColorStop(0, 'rgba(23,23,27,0.14)'); g.addColorStop(1, 'rgba(23,23,27,0)');
                        return g;
                    }
                }]
            },
            options: {
                maintainAspectRatio: false, animation: anim, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: tooltip(function (items) { return 'Tanggal ' + items[0].label; }) },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 10 } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#ecebf0' }, ticks: { callback: short, maxTicksLimit: 4 } }
                }
            }
        });
    }
})();
</script>
@endpush
