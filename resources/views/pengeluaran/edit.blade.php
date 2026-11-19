@extends('layouts.app')
@section('title', 'Edit Pengeluaran')

@section('content')
<div class="page-head"><div><h1>Edit pengeluaran</h1><div class="sub">{{ $expense->description }}</div></div></div>
<div class="card"><div class="card-body">@include('pengeluaran._form')</div></div>
@endsection
