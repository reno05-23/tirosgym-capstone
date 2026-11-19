@extends('auth.layout')
@section('title', 'Masuk')
@section('content')
    <h1>Masuk</h1>
    <p class="sub">Gunakan akun Owner atau Admin Tiro's Gym.</p>

    @if (session('status'))
        <div class="auth-alert" role="status">{{ session('status') }}</div>
    @endif

    <form method="post" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="auth-field">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="auth-err">{{ $message }}</div>
            @enderror
        </div>

        <div class="auth-field">
            <label class="form-label" for="password">Password</label>
            <div class="pw-wrap">
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="form-control @error('password') is-invalid @enderror">
                <button type="button" class="pw-toggle" id="pw-toggle" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')
                <div class="auth-err">{{ $message }}</div>
            @enderror
        </div>

        <div class="auth-row">
            <div class="form-check m-0">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <a href="{{ route('password.request') }}" class="auth-link">Lupa password?</a>
        </div>

        <button class="btn-go" type="submit">Masuk</button>
    </form>

    <p class="auth-foot">Admin yang lupa password juga bisa minta Owner mengatur ulang lewat menu Kelola Akun.</p>
@endsection
