@extends('layouts.dashboard')
@section('title', 'Kelola Stok')
@section('heading', 'Kelola Stok')

@section('content')
<p class="text-muted">Ubah jumlah stok langsung di sini. Stok 0 otomatis menandai produk Habis; stok terisi lagi akan mengaktifkannya kembali (selama belum kedaluwarsa).</p>
<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Produk</th><th class="text-center">Stok awal</th><th>Status</th><th style="width:260px">Stok tersedia</th></tr></thead>
            <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($product->primaryImage)
                                <img src="{{ asset('storage/'.$product->primaryImage->image_path) }}" class="fl-thumb" alt="">
                            @else
                                <div class="fl-thumb-empty"><i class="bi bi-image"></i></div>
                            @endif
                            <strong>{{ $product->name }}</strong>
                        </div>
                    </td>
                    <td class="text-center">{{ $product->initial_stock }}</td>
                    <td><x-badge :value="$product->status" kind="product" /></td>
                    <td>
                        <form method="POST" action="{{ route('tenant.stock.update', $product) }}" class="d-flex gap-2">
                            @csrf @method('PUT')
                            <input type="number" name="stock" min="0" max="100000" step="1" value="{{ old('stock', $product->stock) }}" class="form-control" style="max-width:120px" aria-label="Stok {{ $product->name }}">
                            <button class="btn btn-sm btn-fl">Simpan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="fl-empty">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@error('stock') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
<div class="mt-3">{{ $products->links() }}</div>
@endsection
