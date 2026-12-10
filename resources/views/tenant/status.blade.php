@extends('layouts.dashboard')
@section('title', 'Status Toko')
@section('heading', 'Status Toko')

@section('content')
<div class="fl-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h2 class="h4 mb-1">{{ $tenant->store_name }}</h2>
            <p class="text-muted mb-0">{{ $tenant->address }}, {{ $tenant->district }}, {{ $tenant->city }}, {{ $tenant->province }}</p>
        </div>
        <x-status-badge :status="$tenant->verification_status" />
    </div>

    @switch($tenant->verification_status)
        @case('pending')
            <div class="alert alert-warning mb-0"><i class="bi bi-hourglass-split me-1"></i> Pendaftaran Anda sedang diperiksa Admin. Anda belum dapat berjualan sampai toko disetujui.</div>
            @break
        @case('approved')
            <div class="alert alert-success mb-3"><i class="bi bi-patch-check-fill me-1"></i> Toko Anda sudah disetujui. Anda dapat mulai berjualan.</div>
            <a href="{{ route('tenant.dashboard') }}" class="btn btn-fl">Buka Dashboard</a>
            @break
        @case('rejected')
            <div class="alert alert-danger mb-0">
                <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-1"></i> Pendaftaran ditolak</div>
                <div>Alasan Admin: {{ $tenant->rejection_reason }}</div>
            </div>
            @break
        @case('suspended')
            <div class="alert alert-secondary mb-0"><i class="bi bi-slash-circle-fill me-1"></i> Toko Anda sedang ditangguhkan. Silakan hubungi Admin.</div>
            @break
    @endswitch
</div>

<div class="fl-card p-4 mb-4">
    <h3 class="h6 mb-3">Foto toko yang dikirim</h3>
    <div class="row g-3">
        @forelse ($tenant->documents as $doc)
            <div class="col-md-4 col-6">
                <img src="{{ asset('storage/'.$doc->file_path) }}" class="fl-photo" alt="Foto {{ $doc->document_type }}">
                <div class="small text-muted mt-1">{{ $doc->document_type === 'storefront' ? 'Bagian depan' : ($doc->document_type === 'interior' ? 'Bagian dalam' : 'Lainnya') }}</div>
            </div>
        @empty
            <p class="text-muted mb-0">Belum ada foto.</p>
        @endforelse
    </div>
</div>

@if ($tenant->verification_status === 'rejected')
<div class="fl-card p-4">
    <h3 class="h6 mb-1">Perbaiki data dan ajukan ulang</h3>
    <p class="text-muted">Perbaiki bagian yang disebutkan Admin. Foto baru hanya perlu diunggah jika ingin diganti.</p>
    <form method="POST" action="{{ route('tenant.resubmit') }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="store_name">Nama toko</label>
                <input id="store_name" name="store_name" value="{{ old('store_name', $tenant->store_name) }}" class="form-control @error('store_name') is-invalid @enderror" required>
                @error('store_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $tenant->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="address">Alamat lengkap</label>
                <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $tenant->address) }}</textarea>
                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="province">Provinsi</label>
                <input id="province" name="province" value="{{ old('province', $tenant->province) }}" class="form-control @error('province') is-invalid @enderror" required>
                @error('province') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="city">Kota</label>
                <input id="city" name="city" value="{{ old('city', $tenant->city) }}" class="form-control @error('city') is-invalid @enderror" required>
                @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="district">Kecamatan</label>
                <input id="district" name="district" value="{{ old('district', $tenant->district) }}" class="form-control @error('district') is-invalid @enderror" required>
                @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="storefront_photo">Ganti foto depan (opsional)</label>
                <input type="file" id="storefront_photo" name="storefront_photo" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('storefront_photo') is-invalid @enderror">
                @error('storefront_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="interior_photo">Ganti foto dalam (opsional)</label>
                <input type="file" id="interior_photo" name="interior_photo" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('interior_photo') is-invalid @enderror">
                @error('interior_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <button class="btn btn-fl mt-4"><i class="bi bi-send me-1"></i> Ajukan Ulang</button>
    </form>
</div>
@endif
@endsection
