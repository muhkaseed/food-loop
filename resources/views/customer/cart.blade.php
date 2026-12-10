@extends('layouts.app')
@section('title', 'Keranjang')

@section('content')
<h1 class="h3 mb-1">Keranjang</h1>
<p class="text-muted">Pesanan dibuat per toko. Setiap toko di keranjang di-checkout terpisah.</p>

@if ($groups->isEmpty())
    <div class="fl-card fl-empty"><i class="bi bi-cart3 fs-1 d-block mb-2"></i>Keranjang masih kosong.<div class="mt-3"><a href="{{ route('products.index') }}" class="btn btn-fl">Jelajahi Produk</a></div></div>
@endif

@foreach ($groups as $g)
<div class="fl-card mb-4">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="{{ route('stores.show', $g->tenant->slug) }}" class="fw-bold text-decoration-none"><i class="bi bi-shop"></i> {{ $g->tenant->store_name }}</a>
        @unless ($g->tenant->isApproved()) <span class="fl-badge bad">Toko tidak melayani pesanan</span> @endunless
    </div>
    @foreach ($g->lines as $line)
        @php $p = $line->product; @endphp
        <div class="p-3 border-bottom d-flex gap-3 align-items-center flex-wrap {{ $line->available ? '' : 'fl-line-off' }}">
            @if ($p->primaryImage)<img class="fl-thumb" style="width:64px;height:64px" src="{{ asset('storage/'.$p->primaryImage->image_path) }}" alt="">
            @else <div class="fl-thumb-empty" style="width:64px;height:64px"><i class="bi bi-basket2"></i></div>@endif
            <div class="flex-grow-1" style="min-width:160px">
                <a href="{{ route('products.show', $p->slug) }}" class="fw-bold text-decoration-none">{{ $p->name }}</a>
                <div class="small text-muted">Rp {{ number_format($p->discount_price, 0, ',', '.') }} · stok {{ $p->stock }}</div>
                @unless ($line->available)<div class="small text-danger fw-semibold"><i class="bi bi-exclamation-circle"></i> {{ $line->issue }}</div>@endunless
            </div>
            <form method="POST" action="{{ route('cart.update', $p) }}" class="d-flex gap-2">
                @csrf @method('PATCH')
                <div class="fl-qty">
                    <button type="button" data-qty="-1" aria-label="Kurangi">−</button>
                    <input type="number" name="quantity" value="{{ $line->quantity }}" min="1" max="99" aria-label="Jumlah">
                    <button type="button" data-qty="1" aria-label="Tambah">+</button>
                </div>
                <button class="btn btn-outline-fl btn-sm">Ubah</button>
            </form>
            <div class="fw-bold text-end" style="min-width:110px">Rp {{ number_format($line->subtotal, 0, ',', '.') }}</div>
            <form method="POST" action="{{ route('cart.remove', $p) }}" data-confirm="Hapus produk ini dari keranjang?">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button>
            </form>
        </div>
    @endforeach
    <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>Total toko ini: <span class="fl-price fs-5">Rp {{ number_format($g->total, 0, ',', '.') }}</span></div>
        @if ($g->ready)
            @auth
                <a href="{{ route('checkout.show', $g->tenant) }}" class="btn btn-fl">Checkout toko ini <i class="bi bi-arrow-right"></i></a>
            @else
                <a href="{{ route('login') }}" class="btn btn-fl">Masuk untuk checkout</a>
            @endauth
        @else
            <button class="btn btn-secondary" disabled>Perbaiki keranjang untuk checkout</button>
        @endif
    </div>
</div>
@endforeach
@endsection
