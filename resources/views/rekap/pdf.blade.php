@use('App\Support\Fmt')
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
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 9pt; color: #17171b; }
    h2 { font-size: 11pt; color: #17171b; margin: 16px 0 5px 0; padding-bottom: 3px; border-bottom: 2px solid #ff5a1f; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background-color: #17171b; color: #ffffff; font-weight: bold; text-align: left; padding: 5px 7px; font-size: 8.5pt; }
    table.data td { padding: 5px 7px; border-bottom: 1px solid #dcdce2; }
    table.data tr.total td { font-weight: bold; background-color: #f1f0f4; border-top: 1px solid #17171b; }
    table.data tr.hl td { background-color: #fff1ea; }
    table.data th.r, table.data td.r { text-align: right; }
    div.sec { page-break-inside: avoid; }
    .bad { color: #c0392b; }
    .note { color: #6b6b76; font-size: 8pt; }
    table.sum { width: 100%; border-collapse: separate; }
    table.sum td { border: 1px solid #dcdce2; padding: 8px 10px; width: 33%; vertical-align: top; }
    table.sum td.dark { background-color: #17171b; color: #ffffff; border: 1px solid #17171b; }
    div.sl { font-size: 8pt; }
    div.sv { font-size: 14pt; font-weight: bold; margin-top: 3px; }
    div.sn { font-size: 7.5pt; color: #6b6b76; margin-top: 4px; }
    div.sn2 { font-size: 7.5pt; color: #c9c9d2; margin-top: 4px; }
</style>
</head>
<body>

<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#000000;">
    <tr>
        <td width="34%" style="padding: 10px 14px;"><img src="{{ $logo }}" height="46"></td>
        <td width="66%" align="right" style="padding: 10px 14px; color:#ffffff;">
            <div style="font-size: 15pt; font-weight: bold;">Rekap Keuangan</div>
            <div style="font-size: 10pt; color: #ff7a45;">{{ Fmt::monthLabel($ym) }}</div>
        </td>
    </tr>
</table>
<div style="height:4px; background-color:#ff5a1f;"></div>
<div class="note" style="margin: 5px 0 10px 0;">Dicetak {{ $printedAt }} WIB oleh {{ $printedBy }}</div>

<table class="sum">
    <tr>
        <td class="dark">
            <div class="sl">Total kotor</div>
            <div class="sv">{{ Fmt::rp($report['income_total']) }}</div>
            <div class="sn2">Semua pemasukan, sebelum dikurangi apa pun</div>
        </td>
        <td>
            <div class="sl">Gaji PT + insentif dan pengeluaran</div>
            <div class="sv">- {{ Fmt::rp($report['salary_total'] + $report['expense_total']) }}</div>
            <div class="sn">Gaji {{ Fmt::rp($report['salary_total']) }} / pengeluaran {{ Fmt::rp($report['expense_total']) }}</div>
        </td>
        <td>
            <div class="sl">Total bersih</div>
            <div class="sv {{ $report['net'] < 0 ? 'bad' : '' }}">{{ Fmt::rp($report['net']) }}</div>
            <div class="sn">Kotor - gaji - pengeluaran</div>
        </td>
    </tr>
</table>

<div class="sec">
<h2>Rincian total kotor</h2>
<table class="data">
    <thead><tr><th>Komponen</th><th class="r">Nominal</th></tr></thead>
    <tbody>
    @foreach ($kotorParts as [$label, $val])
        <tr><td>{{ $label }}</td><td class="r">{{ Fmt::rp($val) }}</td></tr>
    @endforeach
    <tr class="total"><td>Total kotor</td><td class="r">{{ Fmt::rp($report['income_total']) }}</td></tr>
    </tbody>
</table>
</div>

<div class="sec">
<h2>Dana perawatan alat dan listrik</h2>
<table class="data">
    <thead><tr><th>Pos</th><th class="r">Dana masuk</th><th class="r">Pengeluaran</th><th class="r">Saldo</th></tr></thead>
    <tbody>
        <tr>
            <td>Perawatan alat</td>
            <td class="r">{{ Fmt::rp($report['maintenance_fund']) }}</td>
            <td class="r">{{ Fmt::rp($report['maintenance_spent']) }}</td>
            <td class="r {{ $report['maintenance_balance'] < 0 ? 'bad' : '' }}"><b>{{ Fmt::rp($report['maintenance_balance']) }}</b></td>
        </tr>
        <tr>
            <td>Listrik</td>
            <td class="r">{{ Fmt::rp($report['electricity_fund']) }}</td>
            <td class="r">{{ Fmt::rp($report['electricity_spent']) }}</td>
            <td class="r {{ $report['electricity_balance'] < 0 ? 'bad' : '' }}"><b>{{ Fmt::rp($report['electricity_balance']) }}</b></td>
        </tr>
    </tbody>
</table>
</div>

<div class="sec">
<h2>Rekap gaji PT</h2>
<table class="data">
    <thead><tr><th>PT</th><th class="r">Komisi</th><th class="r">Insentif</th><th class="r">Total</th></tr></thead>
    <tbody>
    @forelse ($report['trainers'] as $row)
        <tr>
            <td>{{ $row['trainer']->name }}</td>
            <td class="r">{{ Fmt::num($row['total'] - $row['insentif']) }}</td>
            <td class="r">{{ Fmt::num($row['insentif']) }}</td>
            <td class="r"><b>{{ Fmt::rp($row['total']) }}</b></td>
        </tr>
    @empty
        <tr><td colspan="4" class="note">Belum ada PT.</td></tr>
    @endforelse
    <tr class="total">
        <td>Total gaji</td>
        <td class="r">{{ Fmt::num($rowsTrainer->sum('total') - $rowsTrainer->sum('insentif')) }}</td>
        <td class="r">{{ Fmt::num($rowsTrainer->sum('insentif')) }}</td>
        <td class="r">{{ Fmt::rp($report['salary_total']) }}</td>
    </tr>
    </tbody>
</table>
</div>

<div class="sec">
<h2>Client per PT</h2>
<table class="data">
    <thead><tr><th>PT</th><th class="r">Client</th><th class="r">Transaksi</th><th class="r">Pemasukan dibawa</th></tr></thead>
    <tbody>
    @forelse ($report['trainers'] as $row)
        <tr>
            <td>{{ $row['trainer']->name }}</td>
            <td class="r">{{ $row['clients'] }}</td>
            <td class="r">{{ $row['transactions'] }}</td>
            <td class="r">{{ Fmt::num($row['revenue']) }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="note">Belum ada PT.</td></tr>
    @endforelse
    </tbody>
</table>
</div>

<div class="sec">
<h2>Rekap member</h2>
<div class="note" style="margin-bottom:4px;">Total member {{ $m['total'] }} / bayar bulan ini {{ $m['active'] }} / member baru {{ $m['new'] }}</div>
<table class="data">
    <thead><tr><th>Jenis</th><th class="r">Member</th><th class="r">Transaksi</th><th class="r">Nominal</th></tr></thead>
    <tbody>
    @foreach (\App\Models\Transaction::TYPE_LABELS as $type => $label)
        <tr>
            <td>{{ $label }}</td>
            <td class="r">{{ $m['by_type'][$type]['members'] }}</td>
            <td class="r">{{ $m['by_type'][$type]['transactions'] }}</td>
            <td class="r">{{ Fmt::num($m['by_type'][$type]['amount']) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<div class="sec">
<h2>Ringkasan tahun {{ $year }}</h2>
<table class="data">
    <thead><tr><th>Bulan</th><th class="r">Total kotor</th><th class="r">Gaji PT</th><th class="r">Pengeluaran</th><th class="r">Total bersih</th><th class="r">Member bayar</th></tr></thead>
    <tbody>
    @foreach ($months as $mo)
        <tr class="{{ $mo['ym'] === $ym ? 'hl' : '' }}">
            <td>{{ Fmt::monthLabel($mo['ym']) }}</td>
            <td class="r">{{ Fmt::num($mo['income_total']) }}</td>
            <td class="r">{{ Fmt::num($mo['salary_total']) }}</td>
            <td class="r">{{ Fmt::num($mo['expense_total']) }}</td>
            <td class="r {{ $mo['net'] < 0 ? 'bad' : '' }}"><b>{{ Fmt::num($mo['net']) }}</b></td>
            <td class="r">{{ $mo['members']['active'] }}</td>
        </tr>
    @endforeach
    <tr class="total">
        <td>Total {{ $year }}</td>
        <td class="r">{{ Fmt::num(collect($months)->sum('income_total')) }}</td>
        <td class="r">{{ Fmt::num(collect($months)->sum('salary_total')) }}</td>
        <td class="r">{{ Fmt::num(collect($months)->sum('expense_total')) }}</td>
        <td class="r">{{ Fmt::num(collect($months)->sum('net')) }}</td>
        <td></td>
    </tr>
    </tbody>
</table>
</div>

</body>
</html>
