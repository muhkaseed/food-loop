@extends('layouts.dashboard')
@section('title', 'Pengaturan QRIS')
@section('heading', 'Pengaturan QRIS')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="fl-card p-4">
            <h2 class="h6 mb-1">QRIS toko</h2>
            <p class="text-muted small">Unggah gambar QRIS toko Anda. Customer akan melihat gambar ini saat membayar, lalu mengunggah bukti pembayaran yang Anda periksa lewat aplikasi merchant atau rekening.</p>
            <form method="POST" action="{{ route('tenant.qris.update') }}" enctype="multipart/form-data" novalidate>
                @csrf @method('PUT')
                <div class="mb-3">
                    <label for="qris_image" class="form-label">Gambar QRIS {{ $qris ? '(kosongkan jika tidak diganti)' : '' }}</label>
                    <input type="file" id="qris_image" name="qris_image" accept=".jpg,.jpeg,.png,.webp" data-preview="#prev_qris" class="form-control @error('qris_image') is-invalid @enderror">
                    @error('qris_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">JPG, PNG, atau WEBP, maks. 2 MB.</div>
                </div>
                <div class="mb-3">
                    <label for="account_name" class="form-label">Nama pemilik QRIS <span class="text-muted fw-normal">(opsional)</span></label>
                    <input id="account_name" name="account_name" maxlength="150" value="{{ old('account_name', $qris?->account_name) }}" class="form-control @error('account_name') is-invalid @enderror">
                    @error('account_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="form-check form-switch mb-4">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $qris?->is_active ?? true))>
                    <label class="form-check-label" for="is_active">QRIS aktif (customer bisa memilih pembayaran QRIS)</label>
                </div>
                <button class="btn btn-fl">Simpan QRIS</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fl-card p-4 text-center">
            <h2 class="h6 mb-3 text-start">Pratinjau</h2>
            @if ($qris)
                <img id="prev_qris" src="{{ asset('storage/'.$qris->qris_image) }}" class="img-fluid rounded border" style="max-height:380px" alt="QRIS toko">
                <div class="mt-2">@if($qris->is_active)<span class="fl-badge good">Aktif</span>@else<span class="fl-badge muted">Nonaktif</span>@endif</div>
            @else
                <img id="prev_qris" class="img-fluid rounded border d-none" style="max-height:380px" alt="Pratinjau QRIS">
                <div class="fl-empty"><i class="bi bi-qr-code fs-1 d-block mb-2"></i>Belum ada QRIS.</div>
            @endif
        </div>
    </div>
</div>
@endsection
