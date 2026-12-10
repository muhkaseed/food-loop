@extends('layouts.app')
@section('title', $product->name)

@section('content')
@php
    $images = $product->images->sortByDesc('is_primary')->values();
    $pct = $product->discountPercent();
    $reason = match (true) {
        $product->status === 'sold_out' || $product->stock <= 0 => 'Stok habis',
        $product->status === 'expired' || $product->isPastDue() => 'Sudah melewati batas pengambilan / konsumsi',
        default => 'Produk tidak tersedia',
    };
@endphp
<nav class="small mb-3"><a href="{{ route('products.index') }}">Produk</a> <span class="text-muted">/</span> <span class="text-muted">{{ $product->name }}</span></nav>

<div class="row g-4">
    <div class="col-lg-6">
        @if ($images->isNotEmpty())
            <img id="mainImg" src="{{ asset('storage/'.$images[0]->image_path) }}" alt="{{ $product->name }}" class="fl-photo mb-2">
            @if ($images->count() > 1)
                <div class="d-flex gap-2 flex-wrap">
                    @foreach ($images as $im)
                        <img src="{{ asset('storage/'.$im->image_path) }}" alt="" class="fl-thumb" style="width:64px;height:64px;cursor:pointer" onclick="document.getElementById('mainImg').src=this.src">
                    @endforeach
                </div>
            @endif
        @else
            <div class="fl-photo d-grid" style="place-items:center;color:var(--fl-muted);background:var(--fl-green-50)"><i class="bi bi-basket2" style="font-size:4rem"></i></div>
        @endif
    </div>

    <div class="col-lg-6">
        <a href="{{ route('stores.show', $product->tenant->slug) }}" class="small fw-bold text-decoration-none"><i class="bi bi-shop"></i> {{ $product->tenant->store_name }}</a>
        <h1 class="h3 mt-1">{{ $product->name }}</h1>
        <div class="mb-3">
            <span class="fl-price fs-3">Rp {{ number_format($product->discount_price, 0, ',', '.') }}</span>
            <span class="fl-price-old">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
            @if ($pct > 0)<span class="fl-disc position-static ms-1">-{{ $pct }}%</span>@endif
        </div>

        <dl class="row small mb-3">
            <dt class="col-5 text-muted">Kategori</dt><dd class="col-7">{{ $product->category->name }}</dd>
            <dt class="col-5 text-muted">Stok</dt><dd class="col-7">{{ $product->stock }}</dd>
            <dt class="col-5 text-muted">Jadwal ambil</dt><dd class="col-7">{{ $product->pickup_start->format('d M Y H:i') }} – {{ $product->pickup_end->format('d M Y H:i') }}</dd>
            @if ($product->production_date)<dt class="col-5 text-muted">Tanggal produksi</dt><dd class="col-7">{{ $product->production_date->format('d M Y') }}</dd>@endif
            @if ($product->expiry_date)<dt class="col-5 text-muted">Batas konsumsi</dt><dd class="col-7">{{ $product->expiry_date->format('d M Y') }}</dd>@endif
            <dt class="col-5 text-muted">Lokasi ambil</dt><dd class="col-7">{{ $product->tenant->address }}</dd>
        </dl>

        @if ($product->description)<p>{{ $product->description }}</p>@endif
        @if ($product->storage_instruction)<div class="fl-note mb-2"><i class="bi bi-thermometer-snow"></i> <strong>Penyimpanan:</strong> {{ $product->storage_instruction }}</div>@endif
        @if ($product->allergen_information)<div class="fl-note mb-3"><i class="bi bi-exclamation-triangle"></i> <strong>Alergen:</strong> {{ $product->allergen_information }}</div>@endif

        @if (! $canShop)
            <div class="alert alert-info mb-0">Akun {{ auth()->user()->role === 'tenant' ? 'Tenant' : 'Admin' }} tidak dapat membeli produk. Gunakan akun Customer untuk berbelanja.</div>
        @elseif (! $purchasable)
            <div class="alert alert-warning mb-0"><i class="bi bi-slash-circle"></i> {{ $reason }}. Produk ini tidak dapat dibeli.</div>
        @else
            <form method="POST" action="{{ route('cart.add') }}" class="d-flex gap-2 align-items-center flex-wrap">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div class="fl-qty">
                    <button type="button" data-qty="-1" aria-label="Kurangi">−</button>
                    <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock - $inCart) }}" aria-label="Jumlah">
                    <button type="button" data-qty="1" aria-label="Tambah">+</button>
                </div>
                <button class="btn btn-fl flex-grow-1"><i class="bi bi-cart-plus"></i> Tambah ke Keranjang</button>
            </form>
            @error('quantity') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            @if ($inCart > 0)<div class="small text-muted mt-2">Sudah ada {{ $inCart }} di keranjang Anda.</div>@endif
            @guest<div class="small text-muted mt-2">Anda perlu <a href="{{ route('login') }}">masuk</a> saat checkout.</div>@endguest
        @endif
        <div class="small text-muted mt-3"><i class="bi bi-bag-check"></i> Ambil langsung di toko — tanpa pengiriman.</div>
    </div>
</div>

@if ($related->isNotEmpty())
    <h2 class="h5 mt-5 mb-3">Produk lain dari {{ $product->tenant->store_name }}</h2>
    <div class="row g-3">
        @foreach ($related as $p)<div class="col-6 col-md-3"><x-product-card :product="$p" /></div>@endforeach
    </div>
@endif
@endsection
