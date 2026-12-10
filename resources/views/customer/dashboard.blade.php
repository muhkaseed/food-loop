@extends('layouts.app')
@section('title', 'Akun Saya')

@section('content')
<h1 class="h3 mb-3">Halo, {{ auth()->user()->name }}!</h1>
@include('partials.customer-nav')

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4"><div class="fl-card fl-stat"><div class="d-flex justify-content-between"><div><div class="text-muted small mb-1">Pesanan aktif</div><div class="num">{{ $activeOrders->count() }}</div></div><div class="icon"><i class="bi bi-hourglass-split"></i></div></div></div></div>
    <div class="col-6 col-md-4"><div class="fl-card fl-stat"><div class="d-flex justify-content-between"><div><div class="text-muted small mb-1">Total pesanan</div><div class="num">{{ $orderCount }}</div></div><div class="icon"><i class="bi bi-receipt"></i></div></div></div></div>
    <div class="col-12 col-md-4"><div class="fl-card fl-stat"><div class="d-flex justify-content-between"><div><div class="text-muted small mb-1">Pesanan selesai</div><div class="num">{{ $completedCount }}</div></div><div class="icon"><i class="bi bi-bag-check"></i></div></div></div></div>
</div>

<div class="fl-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center"><h2 class="h6 mb-0">Pesanan aktif</h2><a href="{{ route('customer.orders.index') }}" class="small fw-bold">Semua pesanan</a></div>
    @forelse ($activeOrders as $o)
        <a href="{{ route('customer.orders.show', $o) }}" class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 text-decoration-none text-body">
            <div><div class="fw-bold">{{ $o->order_code }}</div><div class="small text-muted">{{ $o->tenant->store_name }} · Rp {{ number_format($o->total_amount, 0, ',', '.') }}</div></div>
            <div class="d-flex gap-2"><x-badge :value="$o->order_status" kind="order" /><x-badge :value="$o->payment->payment_status" kind="payment" /></div>
        </a>
    @empty
        <div class="fl-empty">Belum ada pesanan aktif.<div class="mt-3"><a href="{{ route('products.index') }}" class="btn btn-fl">Cari produk surplus</a></div></div>
    @endforelse
</div>
@endsection
