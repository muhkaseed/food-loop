@extends('layouts.auth')
@section('title', 'Masuk')

@section('content')
<h1 class="h3 mb-1">Masuk ke FOOD LOOP</h1>
<p class="text-muted mb-4">Selamat datang kembali! Masuk untuk melanjutkan.</p>

<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="email" autofocus required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <div class="input-group">
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember">Ingat saya</label>
    </div>
    <button class="btn btn-fl w-100 btn-lg">Masuk</button>
</form>

<p class="text-center text-muted mt-4 mb-1">Belum punya akun? <a href="{{ route('register') }}" class="fw-bold">Daftar sebagai Customer</a></p>
<p class="text-center text-muted mb-0">Punya toko? <a href="{{ route('register.tenant') }}" class="fw-bold">Daftar sebagai Tenant</a></p>
@endsection
