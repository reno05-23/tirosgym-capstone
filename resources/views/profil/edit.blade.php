@extends('layouts.app')
@section('title', 'Akun saya')

@section('content')
<div class="page-head">
    <div>
        <h1>Akun saya</h1>
        <div class="sub">{{ $user->name }} · {{ $user->email }} · {{ $user->roleLabel() }}</div>
    </div>
</div>

<div class="card" style="max-width: 560px">
    <div class="panel-head"><div class="t">Ganti password</div></div>
    <div class="card-body pt-3">
        <form method="post" action="{{ route('profil.password') }}">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="p-cur">Password saat ini</label>
                <input id="p-cur" type="password" name="current_password" class="form-control form-control-sm" required autocomplete="current-password">
            </div>
            <div class="mb-3">
                <label class="form-label" for="p-new">Password baru</label>
                <input id="p-new" type="password" name="password" class="form-control form-control-sm" required autocomplete="new-password" aria-describedby="p-hint">
                <div id="p-hint" class="form-text">{{ \App\Support\PasswordPolicy::HINT }}</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="p-new2">Ulangi password baru</label>
                <input id="p-new2" type="password" name="password_confirmation" class="form-control form-control-sm" required autocomplete="new-password">
            </div>
            <button class="btn btn-ink btn-sm px-4">Simpan password</button>
        </form>
    </div>
</div>
@endsection
