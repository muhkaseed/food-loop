@extends('layouts.dashboard')
@section('title', 'Kategori Produk')
@section('heading', 'Kategori Produk')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="fl-card p-4">
            <h2 class="h6 mb-3">Tambah kategori</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label">Nama</label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="100" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi <span class="text-muted fw-normal">(opsional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="500" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button class="btn btn-fl w-100"><i class="bi bi-plus-lg me-1"></i> Tambah</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="fl-card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Nama</th><th>Slug</th><th class="text-center">Produk</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><strong>{{ $category->name }}</strong><br><small class="text-muted">{{ $category->description }}</small></td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td class="text-center">{{ $category->products_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-fl">Ubah</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline" data-confirm="Hapus kategori {{ $category->name }}?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" @disabled($category->products_count > 0) title="{{ $category->products_count > 0 ? 'Masih dipakai produk' : 'Hapus' }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="fl-empty">Belum ada kategori.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
