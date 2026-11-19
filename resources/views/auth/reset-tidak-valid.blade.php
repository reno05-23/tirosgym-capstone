@extends('auth.layout')
@section('title', 'Tautan tidak valid')
@section('content')
    <h1>Tautan tidak valid</h1>
    <p class="sub">Tautan reset password ini sudah dipakai, atau sudah kedaluwarsa (berlaku 60 menit). Minta tautan baru untuk melanjutkan.</p>

    <a class="btn-go" href="{{ route('password.request') }}" style="display:block;text-align:center;text-decoration:none">Minta tautan baru</a>
    <p class="sub" style="margin-top:14px;text-align:center"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
