@extends('layouts.dashboard')
@section('title', 'Periksa Tenant')
@section('heading', 'Periksa Pendaftaran Tenant')

@section('content')
<a href="{{ $tenant->verification_status === 'pending' ? route('admin.tenants.index') : route('admin.tenants.all') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="fl-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h2 class="h4 mb-0">{{ $tenant->store_name }}</h2>
                <x-status-badge :status="$tenant->verification_status" />
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted fw-semibold">Pemilik</dt><dd class="col-sm-8">{{ $tenant->user->name }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Email</dt><dd class="col-sm-8">{{ $tenant->user->email }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Telepon</dt><dd class="col-sm-8">{{ $tenant->user->phone }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Alamat</dt><dd class="col-sm-8">{{ $tenant->address }}<br>{{ $tenant->district }}, {{ $tenant->city }}, {{ $tenant->province }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Deskripsi</dt><dd class="col-sm-8">{{ $tenant->description ?: '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Terdaftar</dt><dd class="col-sm-8">{{ $tenant->created_at->format('d M Y H:i') }}</dd>
                @if ($tenant->rejection_reason)
                    <dt class="col-sm-4 text-muted fw-semibold">Alasan ditolak</dt><dd class="col-sm-8">{{ $tenant->rejection_reason }}</dd>
                @endif
            </dl>
        </div>

        <div class="fl-card p-4">
            <h3 class="h6 mb-3">Foto toko</h3>
            <div class="row g-3">
                @forelse ($tenant->documents as $doc)
                    <div class="col-sm-6">
                        <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/'.$doc->file_path) }}" class="fl-photo" alt="Foto {{ $doc->document_type }}"></a>
                        <div class="small text-muted mt-1">{{ $doc->document_type === 'storefront' ? 'Bagian depan' : ($doc->document_type === 'interior' ? 'Bagian dalam' : 'Lainnya') }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Tidak ada foto.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="fl-card p-4">
            <h3 class="h6 mb-3">Keputusan verifikasi</h3>
            @if ($tenant->verification_status === 'pending')
                <form method="POST" action="{{ route('admin.tenants.approve', $tenant) }}" data-confirm="Setujui toko {{ $tenant->store_name }}?" class="mb-4">
                    @csrf
                    <button class="btn btn-fl w-100"><i class="bi bi-check-lg me-1"></i> Setujui Toko</button>
                </form>
                <form method="POST" action="{{ route('admin.tenants.reject', $tenant) }}" data-confirm="Tolak pendaftaran {{ $tenant->store_name }}?" novalidate>
                    @csrf
                    <label for="rejection_reason" class="form-label">Alasan penolakan</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" class="form-control @error('rejection_reason') is-invalid @enderror" placeholder="Contoh: foto bagian dalam toko tidak jelas." required>{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <button class="btn btn-outline-danger w-100 mt-2"><i class="bi bi-x-lg me-1"></i> Tolak Pendaftaran</button>
                </form>
            @elseif ($tenant->verification_status === 'approved')
                <p class="text-muted">Toko aktif dan dapat berjualan. Menangguhkan toko akan menghentikan akses fitur berjualan.</p>
                <form method="POST" action="{{ route('admin.tenants.suspend', $tenant) }}" data-confirm="Tangguhkan toko {{ $tenant->store_name }}?">
                    @csrf
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-slash-circle me-1"></i> Tangguhkan Toko</button>
                </form>
            @elseif ($tenant->verification_status === 'suspended')
                <p class="text-muted">Toko sedang ditangguhkan.</p>
                <form method="POST" action="{{ route('admin.tenants.reactivate', $tenant) }}" data-confirm="Aktifkan kembali toko {{ $tenant->store_name }}?">
                    @csrf
                    <button class="btn btn-fl w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Aktifkan Kembali</button>
                </form>
            @else
                <p class="text-muted mb-0">Pendaftaran ditolak. Menunggu Tenant memperbaiki data dan mengajukan ulang.</p>
            @endif
            <hr class="my-4">
            <div class="d-flex justify-content-between small"><span class="text-muted">Jumlah produk</span><strong>{{ $tenant->products()->count() }}</strong></div>
            <div class="d-flex justify-content-between small mt-1"><span class="text-muted">Jumlah pesanan</span><strong>{{ $tenant->orders()->count() }}</strong></div>
        </div>
    </div>
</div>
@endsection
