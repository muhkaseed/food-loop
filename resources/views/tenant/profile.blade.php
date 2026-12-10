@extends('layouts.dashboard')
@section('title', 'Profil Toko')
@section('heading', 'Profil Toko')

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="fl-card p-4">
            <h2 class="h6 mb-3">Informasi toko</h2>
            <form method="POST" action="{{ route('tenant.profile.update') }}" novalidate>
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="store_name">Nama toko</label>
                        <input id="store_name" name="store_name" value="{{ old('store_name', $tenant->store_name) }}" class="form-control @error('store_name') is-invalid @enderror" required>
                        @error('store_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Deskripsi</label>
                        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $tenant->description) }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Alamat lengkap</label>
                        <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $tenant->address) }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @foreach (['province' => 'Provinsi', 'city' => 'Kota', 'district' => 'Kecamatan'] as $f => $l)
                        <div class="col-md-4">
                            <label class="form-label" for="{{ $f }}">{{ $l }}</label>
                            <input id="{{ $f }}" name="{{ $f }}" value="{{ old($f, $tenant->$f) }}" class="form-control @error($f) is-invalid @enderror" required>
                            @error($f) <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
                </div>
                <button class="btn btn-fl mt-4">Simpan Profil Toko</button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="fl-card p-4">
            <h2 class="h6 mb-3">Foto / dokumen toko</h2>
            <div class="row g-3 mb-4">
                @forelse ($tenant->documents as $doc)
                    <div class="col-6">
                        <img src="{{ asset('storage/'.$doc->file_path) }}" class="fl-photo" alt="Foto toko">
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-muted">{{ ['storefront' => 'Bagian depan', 'interior' => 'Bagian dalam', 'other' => 'Lainnya'][$doc->document_type] }}</small>
                            @if ($doc->document_type === 'other')
                                <form method="POST" action="{{ route('tenant.profile.documents.destroy', $doc) }}" data-confirm="Hapus foto ini?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted">Belum ada foto.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('tenant.profile.documents.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <label class="form-label" for="document_type">Unggah foto</label>
                <select id="document_type" name="document_type" class="form-select mb-2 @error('document_type') is-invalid @enderror">
                    <option value="storefront">Bagian depan (mengganti yang lama)</option>
                    <option value="interior">Bagian dalam (mengganti yang lama)</option>
                    <option value="other">Foto tambahan (maks. 5)</option>
                </select>
                <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp" class="form-control mb-1 @error('file') is-invalid @enderror" required>
                @error('file') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                <div class="form-text mb-3">JPG, PNG, atau WEBP, maks. 2 MB.</div>
                <button class="btn btn-outline-fl w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
            </form>
        </div>
    </div>
</div>
@endsection
