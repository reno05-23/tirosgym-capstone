@extends('layouts.app')
@section('title', 'Edit ' . $cfg['title'])

@section('content')
<div class="page-head">
    <div>
        <h1>Edit pembayaran</h1>
        <div class="sub">{{ $cfg['title'] }} · {{ $tx->client_name }}</div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @include('transaksi._form')
        <div class="form-text mt-3">Bagi hasil dihitung ulang memakai tarif yang berlaku saat data disimpan.</div>
    </div>
</div>
@endsection
