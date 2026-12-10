@extends('layouts.dashboard')
@section('title', 'Ubah Kategori')
@section('heading', 'Ubah Kategori')

@section('content')
<a href="{{ route('admin.categories.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="fl-card p-4" style="max-width:560px">
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" novalidate>
        @csrf @method('PUT')
        <div class="mb-3">
            <label for="name" class="form-label">Nama</label>
            <input id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="100" class="form-control @error('name') is-invalid @enderror" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="500" class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <button class="btn btn-fl">Simpan Perubahan</button>
    </form>
</div>
@endsection
