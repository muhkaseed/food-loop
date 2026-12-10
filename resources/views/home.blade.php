@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
<section class="fl-hero p-4 p-md-5 mb-5">
    <div class="row">
        <div class="col-lg-7 position-relative" style="z-index:1">
            <span class="fl-pill mb-3">Marketplace makanan surplus</span>
            <h1 class="display-4 fw-bold mb-3">Save Food.<br>Save Money.</h1>
            <p class="lead mb-4">Makanan dan minuman yang masih layak dari toko di sekitarmu, dijual dengan harga lebih hemat. Pesan lewat website, ambil langsung di toko.</p>
            <form action="{{ route('products.index') }}" method="GET" class="fl-search mb-3">
                <input type="search" name="q" class="form-control form-control-lg" placeholder="Cari roti, nasi, minuman…" maxlength="100">
                <button class="btn btn-lime btn-lg"><i class="bi bi-search"></i></button>
            </form>
            @guest
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('register') }}" class="btn btn-lime btn-lg">Daftar sebagai Customer</a>
                    <a href="{{ route('register.tenant') }}" class="btn btn-outline-light btn-lg">Jual produk surplus</a>
                </div>
            @else
                <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-lg">Buka Dashboard</a>
            @endguest
        </div>
    </div>
</section>

@if ($categories->isNotEmpty())
<section class="mb-5">
    <h2 class="h4 mb-3">Kategori</h2>
    <div class="d-flex flex-wrap gap-2">
        @foreach ($categories as $c)
            <a href="{{ route('products.index', ['category' => $c->slug]) }}" class="fl-chip">{{ $c->name }}</a>
        @endforeach
    </div>
</section>
@endif

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h4 mb-0">Diskon terbesar hari ini</h2>
        <a href="{{ route('products.index', ['sort' => 'diskon']) }}" class="fw-bold small">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    @forelse ($featured as $product)
        @if ($loop->first)<div class="row g-3">@endif
        <div class="col-6 col-md-4 col-lg-3"><x-product-card :product="$product" /></div>
        @if ($loop->last)</div>@endif
    @empty
        <div class="fl-card fl-empty"><i class="bi bi-basket2 fs-1 d-block mb-2"></i>Belum ada produk surplus yang tersedia saat ini. Silakan cek lagi nanti.</div>
    @endforelse
</section>

@if ($stores->isNotEmpty())
<section class="mb-5">
    <h2 class="h4 mb-3">Toko dengan produk tersedia</h2>
    <div class="row g-3">
        @foreach ($stores as $store)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('stores.show', $store->slug) }}" class="fl-card p-3 d-flex gap-3 align-items-center text-decoration-none h-100">
                    <div class="fl-thumb-empty" style="width:52px;height:52px"><i class="bi bi-shop fs-4"></i></div>
                    <div>
                        <div class="fw-bold text-dark">{{ $store->store_name }}</div>
                        <div class="small text-muted">{{ $store->district }}{{ $store->district && $store->city ? ', ' : '' }}{{ $store->city }}</div>
                        <div class="small fw-semibold" style="color:var(--fl-green)">{{ $store->available_count }} produk tersedia</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif

<section class="mb-5">
    <h2 class="h3 mb-4">Bagaimana FOOD LOOP bekerja?</h2>
    <div class="row g-3">
        <div class="col-md-4"><div class="fl-card fl-step h-100"><div class="n">1</div><h3 class="h6">Toko mengunggah surplus</h3><p class="text-muted mb-0">Tenant terverifikasi menjual produk yang belum terjual dengan harga diskon.</p></div></div>
        <div class="col-md-4"><div class="fl-card fl-step h-100"><div class="n">2</div><h3 class="h6">Customer memesan</h3><p class="text-muted mb-0">Pilih produk, checkout, lalu bayar dengan QRIS atau cash di toko.</p></div></div>
        <div class="col-md-4"><div class="fl-card fl-step h-100"><div class="n">3</div><h3 class="h6">Ambil di toko</h3><p class="text-muted mb-0">Datang sesuai jadwal pengambilan dan tunjukkan kode pesanan. Tanpa kurir.</p></div></div>
    </div>
</section>
@endsection
