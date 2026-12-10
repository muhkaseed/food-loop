@extends('layouts.auth')
@section('title', 'Daftar')

@section('content')
<h1 class="h3 mb-1">Buat akun Customer</h1>
<p class="text-muted mb-4">Daftar gratis dan mulai berburu makanan surplus.</p>

<form method="POST" action="{{ route('register') }}" novalidate>
    @csrf
    @include('auth._account-fields')
    <button class="btn btn-fl w-100 btn-lg mt-4">Daftar</button>
</form>

<p class="text-center text-muted mt-4 mb-1">Sudah punya akun? <a href="{{ route('login') }}" class="fw-bold">Masuk</a></p>
<p class="text-center text-muted mb-0">Ingin berjualan? <a href="{{ route('register.tenant') }}" class="fw-bold">Daftar sebagai Tenant</a></p>
@endsection
