@extends('layouts.app')
@section('title', 'Pesanan Saya')

@section('content')
<h1 class="h3 mb-3">Akun Saya</h1>
@include('partials.customer-nav')

<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'active' ? 'active' : '' }}" href="{{ route('customer.orders.index') }}">Aktif</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'history' ? 'active' : '' }}" href="{{ route('customer.orders.index', ['tab' => 'history']) }}">Riwayat</a></li>
</ul>

@if ($orders->isEmpty())
    <div class="fl-card fl-empty"><i class="bi bi-receipt fs-1 d-block mb-2"></i>{{ $tab === 'active' ? 'Tidak ada pesanan aktif.' : 'Belum ada riwayat pesanan.' }}
        <div class="mt-3"><a href="{{ route('products.index') }}" class="btn btn-fl">Jelajahi Produk</a></div></div>
@else
    <div class="fl-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Toko</th><th>Total</th><th>Pesanan</th><th>Pembayaran</th><th></th></tr></thead>
                <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td class="fw-semibold">{{ $o->order_code }}<div class="small text-muted">{{ $o->created_at->format('d M Y H:i') }}</div></td>
                        <td>{{ $o->tenant->store_name }}</td>
                        <td>Rp {{ number_format($o->total_amount, 0, ',', '.') }}</td>
                        <td><x-badge :value="$o->order_status" kind="order" /></td>
                        <td><x-badge :value="$o->payment->payment_status" kind="payment" /></td>
                        <td class="text-end"><a href="{{ route('customer.orders.show', $o) }}" class="btn btn-sm btn-outline-fl">Detail</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endif
@endsection
