@extends('layouts.dashboard')
@section('title', 'Data Pesanan')
@section('heading', 'Data Pesanan')

@section('content')
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari kode, customer, atau toko"></div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            @foreach (['all' => 'Semua status pesanan', 'pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Disiapkan', 'ready_for_pickup' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="payment" class="form-select">
            @foreach (['all' => 'Semua status bayar', 'unpaid' => 'Belum dibayar', 'waiting_verification' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'rejected' => 'Ditolak', 'refunded' => 'Dikembalikan'] as $k => $l)
                <option value="{{ $k }}" @selected($paymentStatus === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Customer</th><th>Toko</th><th class="text-end">Total</th><th>Bayar</th><th>Pesanan</th><th>Dibuat</th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}" class="fw-bold">{{ $order->order_code }}</a></td>
                    <td>{{ $order->user->name }}</td>
                    <td>{{ $order->tenant->store_name }}</td>
                    <td class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td>@if ($order->payment)<x-badge :value="$order->payment->payment_status" kind="payment" />@else <span class="text-muted">-</span>@endif</td>
                    <td><x-badge :value="$order->order_status" kind="order" /></td>
                    <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="fl-empty">Belum ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
