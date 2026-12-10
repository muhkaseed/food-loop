@extends('layouts.dashboard')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')

@section('content')
<div class="row g-3 mb-4">
    @foreach ([
        ['Menunggu verifikasi', $pendingTenants, 'bi-hourglass-split'],
        ['Tenant disetujui', $approvedTenants, 'bi-shop'],
        ['Customer', $customers, 'bi-people'],
        ['Produk aktif', $activeProducts, 'bi-basket'],
        ['Pesanan hari ini', $ordersToday, 'bi-receipt'],
    ] as [$label, $value, $icon])
        <div class="col-md-6 col-xl">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center h-100">
                <div><div class="text-muted small mb-1">{{ $label }}</div><div class="num">{{ $value }}</div></div>
                <div class="icon"><i class="bi {{ $icon }}"></i></div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="fl-card h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Pendaftaran tenant terbaru</h2>
                <a href="{{ route('admin.tenants.index') }}" class="small fw-bold">Lihat semua</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($latestPending as $tenant)
                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><strong>{{ $tenant->store_name }}</strong><br><small class="text-muted">{{ $tenant->user->name }} &middot; {{ $tenant->created_at->diffForHumans() }}</small></span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                @empty
                    <div class="fl-empty">Tidak ada pendaftaran yang menunggu.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fl-card h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Pesanan terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="small fw-bold">Lihat semua</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($latestOrders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><strong>{{ $order->order_code }}</strong><br><small class="text-muted">{{ $order->user->name }} &middot; {{ $order->tenant->store_name }}</small></span>
                        <x-badge :value="$order->order_status" kind="order" />
                    </a>
                @empty
                    <div class="fl-empty">Belum ada pesanan.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
