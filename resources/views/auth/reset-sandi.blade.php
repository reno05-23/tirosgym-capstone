@extends('auth.layout')
@section('title', 'Password baru')
@section('content')
    <h1>Password baru</h1>
    <p class="sub">Buat password baru untuk akunmu. {{ \App\Support\PasswordPolicy::HINT }}.</p>

    <form method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="auth-field">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="auth-err">{{ $message }}</div>
            @enderror
        </div>

        <div class="auth-field">
            <label class="form-label" for="password">Password baru</label>
            <div class="pw-wrap">
                <input id="password" type="password" name="password" required autofocus autocomplete="new-password"
                       class="form-control @error('password') is-invalid @enderror">
                <button type="button" class="pw-toggle" id="pw-toggle" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')
                <div class="auth-err">{{ $message }}</div>
            @enderror
        </div>

        <div class="auth-field">
            <label class="form-label" for="password_confirmation">Ulangi password baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
        </div>

        <button class="btn-go" type="submit">Simpan password</button>
    </form>
@endsection
