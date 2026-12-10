@extends('layouts.dashboard')
@section('title', 'Pengaturan')
@section('heading', 'Pengaturan Akun')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="fl-card p-4">
            <h2 class="h6 mb-3">Profil</h2>
            <form method="POST" action="{{ route('tenant.settings.profile') }}" novalidate>
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input class="form-control" value="{{ $user->email }}" disabled>
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label">Nama</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label">Telepon</label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button class="btn btn-fl">Simpan Profil</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fl-card p-4">
            <h2 class="h6 mb-3">Ganti password</h2>
            <form method="POST" action="{{ route('tenant.settings.password') }}" novalidate>
                @csrf @method('PUT')
                <div class="mb-3">
                    <label for="current_password" class="form-label">Password saat ini</label>
                    <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" required>
                    @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password baru</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Minimal 8 karakter.</div>
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                </div>
                <button class="btn btn-fl">Ganti Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
