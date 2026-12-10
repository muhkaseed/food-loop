@props(['product'])
@php
    $img = $product->primaryImage?->image_path;
    $pct = $product->discountPercent();
@endphp
<div class="fl-card fl-product h-100">
    <a href="{{ route('products.show', $product->slug) }}" class="fl-product-img">
        @if ($img)
            <img src="{{ asset('storage/'.$img) }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <div class="fl-product-ph"><i class="bi bi-basket2"></i></div>
        @endif
        @if ($pct > 0) <span class="fl-disc">-{{ $pct }}%</span> @endif
    </a>
    <div class="p-3 d-flex flex-column">
        <a href="{{ route('stores.show', $product->tenant->slug) }}" class="small text-muted text-decoration-none"><i class="bi bi-shop"></i> {{ $product->tenant->store_name }}</a>
        <a href="{{ route('products.show', $product->slug) }}" class="fl-product-name">{{ $product->name }}</a>
        <div class="mt-1">
            <span class="fl-price">Rp {{ number_format($product->discount_price, 0, ',', '.') }}</span>
            <span class="fl-price-old">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
        </div>
        <div class="small text-muted mt-2"><i class="bi bi-box-seam"></i> Sisa {{ $product->stock }}</div>
        <div class="small text-muted"><i class="bi bi-clock"></i> Ambil s.d. {{ $product->pickup_end->format('d M, H:i') }}</div>
    </div>
</div>
