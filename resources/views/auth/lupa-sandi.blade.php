@extends('auth.layout')
@section('title', 'Lupa password')
@section('content')
    <h1>Lupa password</h1>
    <p class="sub">Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.</p>

    @if (session('status'))
        <div class="auth-alert" role="status">{{ session('status') }}</div>
    @endif

    <form method="post" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="auth-field">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="auth-err">{{ $message }}</div>
            @enderror
        </div>

        <button class="btn-go" type="submit">Kirim tautan</button>
    </form>

    <p class="auth-foot"><a href="{{ route('login') }}" class="auth-link">Kembali ke halaman masuk</a></p>
@endsection
