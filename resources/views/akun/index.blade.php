@extends('layouts.app')
@use('App\Models\User')
@section('title', 'Kelola Akun')

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola Akun</h1>
        <div class="sub">Siapa saja yang bisa masuk ke aplikasi</div>
    </div>
</div>

<div class="card mb-3">
    <div class="panel-head"><div class="t">Tambah akun</div></div>
    <div class="card-body pt-3">
        <form method="post" action="{{ route('akun.store') }}">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-6 col-xl-3">
                    <label class="form-label" for="a-name">Nama</label>
                    <input id="a-name" type="text" name="name" class="form-control form-control-sm" maxlength="100" required value="{{ old('name') }}">
                </div>
                <div class="col-md-6 col-xl-3">
                    <label class="form-label" for="a-email">Email</label>
                    <input id="a-email" type="email" name="email" class="form-control form-control-sm" maxlength="150" required value="{{ old('email') }}" autocomplete="off">
                </div>
                <div class="col-6 col-xl-2">
                    <label class="form-label" for="a-role">Role</label>
                    <select id="a-role" name="role" class="form-select form-select-sm">
                        @foreach (User::ROLES as $k => $label)
                            <option value="{{ $k }}" @selected(old('role', 'admin') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-xl-2">
                    <label class="form-label" for="a-pass">Password</label>
                    <input id="a-pass" type="password" name="password" class="form-control form-control-sm" required autocomplete="new-password" aria-describedby="a-pass-hint">
                </div>
                <div class="col-6 col-xl-2">
                    <label class="form-label" for="a-pass2">Ulangi password</label>
                    <input id="a-pass2" type="password" name="password_confirmation" class="form-control form-control-sm" required autocomplete="new-password">
                </div>
                <div class="col-12"><button class="btn btn-ink btn-sm px-4">Simpan akun</button></div>
            </div>
            <div id="a-pass-hint" class="form-text mt-2">Password: {{ \App\Support\PasswordPolicy::HINT }}.</div>
            <div class="form-text">Owner: akses penuh. Admin: input pembayaran, minum, pengeluaran, dan Data Member (tanpa hapus data, tarif, penggajian, rekap, dan Data PT).</div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive pt-2">
        <table class="table table-hover">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th class="no-print"></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>
                        <span class="d-flex align-items-center gap-2">
                            <span class="avatar">{{ \App\Support\Fmt::initials($u->name) }}</span>
                            <span class="fw-semibold">{{ $u->name }}</span>
                            @if ($u->id === auth()->id()) <span class="pill">Kamu</span> @endif
                        </span>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td><span class="pill {{ $u->isOwner() ? 'ok' : '' }}">{{ $u->roleLabel() }}</span></td>
                    <td class="text-end no-print" style="white-space: nowrap">
                        <a href="{{ route('akun.edit', $u->id) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $u->name }}"><i class="bi bi-pencil"></i></a>
                        @if ($u->id !== auth()->id())
                            <form action="{{ route('akun.destroy', $u->id) }}" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                @csrf @method('DELETE')
                                <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $u->name }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
