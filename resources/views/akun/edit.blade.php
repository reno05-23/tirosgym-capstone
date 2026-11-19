@extends('layouts.app')
@use('App\Models\User')
@section('title', 'Edit akun ' . $u->name)

@section('content')
<div class="page-head">
    <div>
        <h1>Edit akun</h1>
        <div class="sub">{{ $u->name }} · {{ $u->email }}</div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="post" action="{{ route('akun.update', $u->id) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="e-name">Nama</label>
                    <input id="e-name" type="text" name="name" class="form-control form-control-sm" maxlength="100" required value="{{ old('name', $u->name) }}">
                </div>
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="e-email">Email</label>
                    <input id="e-email" type="email" name="email" class="form-control form-control-sm" maxlength="150" required value="{{ old('email', $u->email) }}">
                </div>
                <div class="col-md-4 col-xl-2">
                    <label class="form-label" for="e-role">Role</label>
                    <select id="e-role" name="role" class="form-select form-select-sm">
                        @foreach (User::ROLES as $k => $label)
                            <option value="{{ $k }}" @selected(old('role', $u->role) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-100"></div>
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="e-pass">Password baru (kosongkan jika tidak diganti)</label>
                    <input id="e-pass" type="password" name="password" class="form-control form-control-sm" autocomplete="new-password" aria-describedby="e-pass-hint">
                    <div id="e-pass-hint" class="form-text">{{ \App\Support\PasswordPolicy::HINT }}</div>
                </div>
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="e-pass2">Ulangi password baru</label>
                    <input id="e-pass2" type="password" name="password_confirmation" class="form-control form-control-sm" autocomplete="new-password">
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-ink btn-sm px-4">Simpan perubahan</button>
                <a href="{{ route('akun.index') }}" class="btn btn-soft btn-sm px-3">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
