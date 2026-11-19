<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Tiro's Gym</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/tiros.css') }}?v={{ @filemtime(public_path('css/tiros.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}?v={{ @filemtime(public_path('css/auth.css')) }}" rel="stylesheet">
</head>
<body class="auth-body">
<main class="auth-stage">
    <div class="auth-slashes" aria-hidden="true">
        <i class="sl sl-a"></i><i class="sl sl-b"></i><i class="sl sl-c"></i><i class="sl sl-d"></i>
        <i class="hl hl-a"></i><i class="hl hl-b"></i>
    </div>

    <p class="auth-tag">Pembukuan Tiro's Gym</p>

    <section class="auth-card">
        <img class="auth-logo" src="{{ asset('img/tiros-club.png') }}" alt="Tiros Club" width="170" height="97">
        @yield('content')
    </section>
</main>

<script>
(function () {
    var btn = document.getElementById('pw-toggle'), input = document.getElementById('password');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
})();
</script>
</body>
</html>
