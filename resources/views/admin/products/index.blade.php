@extends('layouts.dashboard')
@section('title', 'Data Produk')
@section('heading', 'Data Produk')

@section('content')
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari produk atau toko"></div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected($categoryId === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            @foreach (['all' => 'Semua status', 'active' => 'Aktif', 'sold_out' => 'Habis', 'expired' => 'Kedaluwarsa', 'inactive' => 'Nonaktif'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Produk</th><th>Toko</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th>Batas ambil</th><th>Status</th></tr></thead>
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
                    <td>{{ $product->tenant->store_name }}</td>
                    <td class="text-end">
                        <strong>Rp {{ number_format($product->discount_price, 0, ',', '.') }}</strong><br>
                        <small class="text-muted text-decoration-line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</small>
                    </td>
                    <td class="text-center">{{ $product->stock }}</td>
                    <td>{{ $product->pickup_end->format('d M Y H:i') }}</td>
                    <td><x-badge :value="$product->status" kind="product" /></td>
                </tr>
            @empty
                <tr><td colspan="6" class="fl-empty">Belum ada produk. Produk akan muncul setelah Tenant menambahkannya.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
