@extends('layouts.app')
@section('title', 'Edit PT')

@section('content')
<div class="page-head">
    <div>
        <h1>Edit PT</h1>
        <div class="sub">{{ $trainer->name }}</div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="post" action="{{ route('pt.update', $trainer->id) }}">
            @csrf @method('PUT')
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="pt-name">Nama PT</label>
                    <input id="pt-name" type="text" name="name" class="form-control form-control-sm" maxlength="50" required value="{{ old('name', $trainer->name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="pt-phone">No. HP</label>
                    <input id="pt-phone" type="text" name="phone" class="form-control form-control-sm" maxlength="30" value="{{ old('phone', $trainer->phone) }}">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button class="btn btn-ink btn-sm px-4">Simpan perubahan</button>
                <a href="{{ route('pt.index') }}" class="btn btn-soft btn-sm px-3">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
