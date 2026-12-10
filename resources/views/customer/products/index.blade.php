@extends('layouts.app')
@section('title', 'Jelajahi Produk')

@section('content')
<h1 class="h3 mb-3">Jelajahi Produk Surplus</h1>

<form method="GET" action="{{ route('products.index') }}" class="fl-filter mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Cari produk</label>
            <input id="q" type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Nama produk" maxlength="100">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="category">Kategori</label>
            <select id="category" name="category" class="form-select">
                <option value="">Semua</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->slug }}" @selected($category?->id === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="sort">Urutkan</label>
            <select id="sort" name="sort" class="form-select">
                @foreach ($sorts as $k => $label)
                    <option value="{{ $k }}" @selected($sort === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="min_price">Harga min</label>
            <input id="min_price" type="number" min="0" name="min_price" value="{{ $min !== null ? (int) $min : '' }}" class="form-control" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="max_price">Harga maks</label>
            <input id="max_price" type="number" min="0" name="max_price" value="{{ $max !== null ? (int) $max : '' }}" class="form-control" placeholder="100000">
        </div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-fl"><i class="bi bi-funnel"></i> Terapkan</button>
        <a href="{{ route('products.index') }}" class="btn btn-outline-fl">Reset</a>
    </div>
</form>

<p class="text-muted small">{{ $products->total() }} produk ditemukan</p>

@if ($products->isEmpty())
    <div class="fl-card fl-empty"><i class="bi bi-search fs-1 d-block mb-2"></i>Tidak ada produk yang cocok. Coba ubah kata kunci atau filter.</div>
@else
    <div class="row g-3">
        @foreach ($products as $product)
            <div class="col-6 col-md-4 col-lg-3"><x-product-card :product="$product" /></div>
        @endforeach
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endif
@endsection
