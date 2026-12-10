@extends('layouts.dashboard')
@section('title', 'Kelola Produk')
@section('heading', 'Kelola Produk')

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <form method="GET" class="fl-filter d-flex flex-wrap gap-2 flex-grow-1">
        <input type="search" name="q" value="{{ $q }}" class="form-control" style="max-width:280px" placeholder="Cari nama produk">
        <select name="status" class="form-select" style="max-width:200px">
            @foreach (['all' => 'Semua status', 'active' => 'Aktif', 'sold_out' => 'Habis', 'expired' => 'Kedaluwarsa', 'inactive' => 'Nonaktif'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn btn-fl">Terapkan</button>
    </form>
    <a href="{{ route('tenant.products.create') }}" class="btn btn-lime align-self-start"><i class="bi bi-plus-lg me-1"></i> Tambah Produk</a>
</div>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th>Pengambilan</th><th>Status</th><th></th></tr></thead>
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
                            <div><strong>{{ $product->name }}</strong><br><small class="text-muted">{{ $product->category->name }}</small></div>
                        </div>
                    </td>
                    <td class="text-end">
                        <strong>Rp {{ number_format($product->discount_price, 0, ',', '.') }}</strong><br>
                        <small class="text-muted text-decoration-line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</small>
                    </td>
                    <td class="text-center">{{ $product->stock }}</td>
                    <td class="small">{{ $product->pickup_start->format('d M H:i') }}<br>s/d {{ $product->pickup_end->format('d M H:i') }}</td>
                    <td><x-badge :value="$product->status" kind="product" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('tenant.products.edit', $product) }}" class="btn btn-sm btn-outline-fl">Ubah</a>
                        <form method="POST" action="{{ route('tenant.products.destroy', $product) }}" class="d-inline" data-confirm="Hapus produk {{ $product->name }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="fl-empty">Belum ada produk. <a href="{{ route('tenant.products.create') }}" class="fw-bold">Tambah produk pertama</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
