@extends('layouts.app')
@section('title', 'Edit Penjualan Minum')

@section('content')
<div class="page-head"><div><h1>Edit penjualan</h1><div class="sub">{{ $sale->item_name }}</div></div></div>
<div class="card"><div class="card-body">@include('minum._form')</div></div>
@endsection
