<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Tiro's Gym</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/tiros.css') }}?v={{ @filemtime(public_path('css/tiros.css')) }}" rel="stylesheet">
</head>
<body>
@php
    $me = auth()->user();
    // 5th item 'owner' = hanya tampil untuk Owner
    $menu = [
        ['Dashboard', 'bi-grid-1x2', route('dashboard'), 'dashboard*', 'owner'],
        ['group', 'Pemasukan'],
        ['Paket Sesi', 'bi-calendar-check', route('transaksi.index', 'paket'), 'transaksi/paket*'],
        ['Regular Bulanan', 'bi-arrow-repeat', route('transaksi.index', 'bulanan'), 'transaksi/bulanan*'],
        ['Member Harian', 'bi-sun', route('transaksi.index', 'harian'), 'transaksi/harian*'],
        ['Tiros Keliling', 'bi-geo-alt', route('transaksi.index', 'keliling'), 'transaksi/keliling*'],
        ['Penjualan Minum', 'bi-cup-straw', route('minum.index'), 'minum*'],
        ['group', 'Keuangan'],
        ['Pengeluaran', 'bi-receipt', route('pengeluaran.index'), 'pengeluaran*'],
        ['Penggajian', 'bi-wallet2', route('penggajian.index'), 'penggajian*', 'owner'],
        ['Rekap', 'bi-bar-chart-line', route('rekap.index'), 'rekap*', 'owner'],
        ['group', 'Data'],
        ['Data Member', 'bi-people', route('member.index'), 'member*'],
        ['Data PT', 'bi-person-badge', route('pt.index'), 'pt*', 'owner'],
        ['group', 'Pengaturan'],
        ['Kelola Akun', 'bi-shield-lock', route('akun.index'), 'akun*', 'owner'],
        ['Log Aktivitas', 'bi-clock-history', route('log.index'), 'log*', 'owner'],
    ];
    // Sembunyikan menu khusus Owner untuk Admin, lalu buang judul grup yang kosong
    $menu = array_values(array_filter($menu, fn ($i) => ($i[4] ?? null) !== 'owner' || $me->isOwner()));
    $menu = array_values(array_filter($menu, function ($i, $k) use ($menu) {
        return $i[0] !== 'group' || (isset($menu[$k + 1]) && $menu[$k + 1][0] !== 'group');
    }, ARRAY_FILTER_USE_BOTH));
@endphp

<div class="topbar">
    <a href="{{ route('home') }}" class="brand-logo brand-logo-sm" aria-label="Tiro's Gym, ke beranda"><img src="{{ asset('img/tiros-club.png') }}" alt="Tiros Club" height="30"></a>
    <button class="icon-btn" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu"><i class="bi bi-list"></i></button>
</div>

<nav id="sidebar" class="sidebar collapse d-lg-block" aria-label="Menu utama">
    <a href="{{ route('home') }}" class="brand-logo d-none d-lg-block" aria-label="Tiro's Gym, ke beranda"><img src="{{ asset('img/tiros-club.png') }}" alt="Tiros Club" width="160" height="91"></a>
    @foreach ($menu as $item)
        @if ($item[0] === 'group')
            <div class="nav-group">{{ $item[1] }}</div>
        @else
            <a class="side-link {{ request()->is($item[3]) ? 'active' : '' }}" href="{{ $item[2] }}" @if (request()->is($item[3])) aria-current="page" @endif>
                <i class="bi {{ $item[1] }}"></i> {{ $item[0] }}
            </a>
        @endif
    @endforeach
    <div class="user-chip">
        <a href="{{ route('profil.edit') }}" class="user-chip-me" title="Akun saya">
            <span class="avatar">{{ \App\Support\Fmt::initials($me->name) }}</span>
            <span class="min-w-0">
                <span class="user-chip-name">{{ $me->name }}</span>
                <span class="user-chip-role">{{ $me->roleLabel() }}</span>
            </span>
        </a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="icon-btn" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button>
        </form>
    </div>
</nav>

<main class="content">
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Data belum tersimpan. Periksa isian berikut:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
