@extends('layouts.dashboard')
@section('title', 'Dashboard Tenant')
@section('heading', 'Dashboard Tenant')

@section('content')
<div class="fl-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="h4 mb-1">{{ $tenant->store_name }}</h2>
            <p class="text-muted mb-0">{{ $tenant->address }}, {{ $tenant->district }}, {{ $tenant->city }}</p>
        </div>
        <x-status-badge :status="$tenant->verification_status" />
    </div>
</div>

@unless ($hasQris)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-qr-code"></i>
        <div class="flex-grow-1">QRIS toko belum diatur atau nonaktif, jadi customer belum bisa membayar dengan QRIS.</div>
        <a href="{{ route('tenant.qris.edit') }}" class="btn btn-sm btn-fl">Atur QRIS</a>
    </div>
@endunless

<div class="row g-3 mb-4">
    @foreach ([
        ['Produk aktif', $activeProducts, 'bi-basket'],
        ['Total stok tersedia', $totalStock, 'bi-boxes'],
        ['Pesanan baru', $newOrders, 'bi-bag-plus'],
        ['Menunggu verifikasi bayar', $waitingPayments, 'bi-hourglass-split'],
        ['Pendapatan lunas', 'Rp '.number_format($revenue, 0, ',', '.'), 'bi-cash-coin'],
    ] as [$label, $value, $icon])
        <div class="col-md-6 col-xl">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center h-100">
                <div><div class="text-muted small mb-1">{{ $label }}</div><div class="num" style="font-size:1.6rem">{{ $value }}</div></div>
                <div class="icon"><i class="bi {{ $icon }}"></i></div>
            </div>
        </div>
    @endforeach
</div>

<div class="fl-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">Pesanan terbaru</h2>
        <a href="{{ route('tenant.orders.index') }}" class="small fw-bold">Lihat semua</a>
    </div>
    <div class="list-group list-group-flush">
        @forelse ($latestOrders as $order)
            <a href="{{ route('tenant.orders.show', $order) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><strong>{{ $order->order_code }}</strong><br><small class="text-muted">{{ $order->user->name }} &middot; Rp {{ number_format($order->total_amount, 0, ',', '.') }}</small></span>
                <x-badge :value="$order->order_status" kind="order" />
            </a>
        @empty
            <div class="fl-empty">Belum ada pesanan masuk.</div>
        @endforelse
    </div>
</div>
@endsection
