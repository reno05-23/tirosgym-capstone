@extends('layouts.app')
@section('title', 'Edit ' . $member->name)

@section('content')
<div class="page-head">
    <div>
        <h1>Edit member</h1>
        <div class="sub">{{ $member->name }}</div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="post" action="{{ route('member.update', $member->id) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="e-name">Nama member</label>
                    <input id="e-name" type="text" name="name" class="form-control form-control-sm" maxlength="100" required value="{{ old('name', $member->name) }}">
                    <div class="form-text">Nama di riwayat pembayaran ikut berubah.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="e-phone">No. HP</label>
                    <input id="e-phone" type="text" name="phone" class="form-control form-control-sm" maxlength="30" value="{{ old('phone', $member->phone) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="e-pt">PT utama</label>
                    <select id="e-pt" name="trainer_id" class="form-select form-select-sm">
                        <option value="">Belum ada</option>
                        @foreach ($trainers as $t)
                            <option value="{{ $t->id }}" @selected((string) old('trainer_id', $member->trainer_id) === (string) $t->id)>{{ $t->name }}{{ $t->is_active ? '' : ' (nonaktif)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="e-joined">Tanggal bergabung</label>
                    <input id="e-joined" type="date" name="joined_at" class="form-control form-control-sm" value="{{ old('joined_at', optional($member->joined_at)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="e-note">Catatan</label>
                    <input id="e-note" type="text" name="note" class="form-control form-control-sm" maxlength="255" value="{{ old('note', $member->note) }}">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="e-active" name="is_active" value="1" @checked(old('is_active', $member->is_active))>
                        <label class="form-check-label" for="e-active">Member aktif</label>
                        <div class="form-text">Matikan hanya jika member berhenti permanen. Masa aktif (1 bulan) dihitung otomatis dari pembayaran terakhir.</div>
                    </div>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button class="btn btn-ink btn-sm px-4">Simpan perubahan</button>
                <a href="{{ route('member.show', $member->id) }}" class="btn btn-soft btn-sm px-3">Batal</a>
            </div>
        </form>
    </div>
</div>

@if (auth()->user()->isOwner())
<div class="card">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="fw-semibold">Hapus member</div>
            <div class="panel-sub">Hanya bisa untuk member tanpa riwayat pembayaran. Selain itu, nonaktifkan saja.</div>
        </div>
        <form method="post" action="{{ route('member.destroy', $member->id) }}" onsubmit="return confirm('Hapus member {{ addslashes($member->name) }}?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger-soft btn-sm px-3"><i class="bi bi-trash"></i> Hapus {{ $member->name }}</button>
        </form>
    </div>
</div>
@endif
@endsection
