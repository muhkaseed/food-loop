@extends('layouts.auth')
@section('title', 'Daftar Tenant')

@section('content')
<h1 class="h3 mb-1">Daftar sebagai Tenant</h1>
<p class="text-muted mb-4">Jual makanan dan minuman surplus tokomu. Pendaftaran akan diperiksa Admin sebelum kamu bisa berjualan.</p>

<form method="POST" action="{{ route('register.tenant') }}" enctype="multipart/form-data" novalidate>
    @csrf
    <h2 class="h6 text-uppercase text-muted mb-3">1. Data akun</h2>
    @include('auth._account-fields')

    <h2 class="h6 text-uppercase text-muted mt-4 mb-3">2. Data toko</h2>
    <div class="row g-3">
        <div class="col-12">
            <label for="store_name" class="form-label">Nama toko</label>
            <input type="text" id="store_name" name="store_name" value="{{ old('store_name') }}" class="form-control @error('store_name') is-invalid @enderror" maxlength="150" required>
            @error('store_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <label for="description" class="form-label">Deskripsi toko <span class="text-muted fw-normal">(opsional)</span></label>
            <textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror" maxlength="2000">{{ old('description') }}</textarea>
            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <label for="address" class="form-label">Alamat lengkap</label>
            <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror" maxlength="1000" required>{{ old('address') }}</textarea>
            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label for="province" class="form-label">Provinsi</label>
            <input type="text" id="province" name="province" value="{{ old('province', 'Jawa Timur') }}" class="form-control @error('province') is-invalid @enderror" required>
            @error('province') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label for="city" class="form-label">Kota</label>
            <input type="text" id="city" name="city" value="{{ old('city', 'Surabaya') }}" class="form-control @error('city') is-invalid @enderror" required>
            @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label for="district" class="form-label">Kecamatan</label>
            <input type="text" id="district" name="district" value="{{ old('district') }}" class="form-control @error('district') is-invalid @enderror" required>
            @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <h2 class="h6 text-uppercase text-muted mt-4 mb-3">3. Foto toko</h2>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="storefront_photo" class="form-label">Foto bagian depan</label>
            <input type="file" id="storefront_photo" name="storefront_photo" accept=".jpg,.jpeg,.png,.webp" data-preview="#prev_front" class="form-control @error('storefront_photo') is-invalid @enderror" required>
            @error('storefront_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <img id="prev_front" class="fl-photo mt-2 d-none" alt="Pratinjau foto depan">
        </div>
        <div class="col-md-6">
            <label for="interior_photo" class="form-label">Foto bagian dalam</label>
            <input type="file" id="interior_photo" name="interior_photo" accept=".jpg,.jpeg,.png,.webp" data-preview="#prev_inside" class="form-control @error('interior_photo') is-invalid @enderror" required>
            @error('interior_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <img id="prev_inside" class="fl-photo mt-2 d-none" alt="Pratinjau foto dalam">
        </div>
        <div class="col-12 form-text mt-0">Format JPG, PNG, atau WEBP. Maksimal 2 MB per foto.</div>
    </div>

    <button class="btn btn-fl w-100 btn-lg mt-4">Kirim Pendaftaran</button>
</form>

<p class="text-center text-muted mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}" class="fw-bold">Masuk</a></p>
@endsection
