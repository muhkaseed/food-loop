@extends('layouts.dashboard')
@section('title', 'Pesanan Masuk')
@section('heading', 'Pesanan Masuk')

@section('content')
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-5"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari kode pesanan, kode ambil, atau customer"></div>
    <div class="col-md-5">
        <select name="status" class="form-select">
            @foreach (['active' => 'Sedang berjalan', 'all' => 'Semua', 'pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Disiapkan', 'ready_for_pickup' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Customer</th><th class="text-end">Total</th><th>Bayar</th><th>Pesanan</th><th>Dibuat</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="fw-bold">{{ $order->order_code }}</td>
                    <td>{{ $order->user->name }}</td>
                    <td class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td>@if ($order->payment)<x-badge :value="$order->payment->payment_status" kind="payment" />@else - @endif</td>
                    <td><x-badge :value="$order->order_status" kind="order" /></td>
                    <td>{{ $order->created_at->format('d M H:i') }}</td>
                    <td class="text-end"><a href="{{ route('tenant.orders.show', $order) }}" class="btn btn-sm btn-outline-fl">Proses</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="fl-empty">Tidak ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
