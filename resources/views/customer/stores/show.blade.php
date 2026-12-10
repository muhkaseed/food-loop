@extends('layouts.app')
@section('title', $tenant->store_name)

@section('content')
<div class="fl-card p-4 mb-4">
    <div class="d-flex gap-3 align-items-start">
        <div class="fl-thumb-empty" style="width:64px;height:64px"><i class="bi bi-shop fs-3"></i></div>
        <div>
            <h1 class="h4 mb-1">{{ $tenant->store_name }} <i class="bi bi-patch-check-fill" style="color:var(--fl-green)" title="Toko terverifikasi"></i></h1>
            <div class="text-muted small"><i class="bi bi-geo-alt"></i> {{ $tenant->address }}{{ $tenant->district ? ', '.$tenant->district : '' }}{{ $tenant->city ? ', '.$tenant->city : '' }}</div>
            @if ($tenant->description)<p class="mt-2 mb-0">{{ $tenant->description }}</p>@endif
        </div>
    </div>
</div>

<h2 class="h5 mb-3">Produk tersedia</h2>
@if ($products->isEmpty())
    <div class="fl-card fl-empty"><i class="bi bi-basket2 fs-1 d-block mb-2"></i>Toko ini belum memiliki produk yang tersedia saat ini.</div>
@else
    <div class="row g-3">
        @foreach ($products as $product)<div class="col-6 col-md-4 col-lg-3"><x-product-card :product="$product" /></div>@endforeach
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endif
@endsection
