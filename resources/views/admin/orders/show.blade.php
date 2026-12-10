@extends('layouts.dashboard')
@section('title', 'Detail Pesanan')
@section('heading', 'Detail Pesanan')

@section('content')
<a href="{{ route('admin.orders.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="fl-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h2 class="h5 mb-0">{{ $order->order_code }}</h2>
                <x-badge :value="$order->order_status" kind="order" />
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted fw-semibold">Customer</dt><dd class="col-sm-8">{{ $order->user->name }} <small class="text-muted">({{ $order->user->email }})</small></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Toko</dt><dd class="col-sm-8">{{ $order->tenant->store_name }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Metode bayar</dt><dd class="col-sm-8">{{ $order->payment_method === 'qris' ? 'QRIS' : 'Cash di toko' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Kode ambil</dt><dd class="col-sm-8"><code>{{ $order->pickup_code }}</code></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Jadwal ambil</dt><dd class="col-sm-8">{{ $order->pickup_date?->format('d M Y H:i') ?? '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Batas waktu</dt><dd class="col-sm-8">{{ $order->expires_at?->format('d M Y H:i') ?? '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Catatan</dt><dd class="col-sm-8">{{ $order->notes ?: '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Dibuat</dt><dd class="col-sm-8">{{ $order->created_at->format('d M Y H:i') }}</dd>
            </dl>
        </div>
        <div class="fl-card">
            <div class="p-3 border-bottom"><h3 class="h6 mb-0">Produk dipesan</h3></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Produk</th><th class="text-center">Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end">Rp {{ number_format($item->discount_price, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="fl-card p-4">
            <h3 class="h6 mb-3">Pembayaran</h3>
            @if ($order->payment)
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-muted fw-semibold">Status</dt><dd class="col-sm-7"><x-badge :value="$order->payment->payment_status" kind="payment" /></dd>
                    <dt class="col-sm-5 text-muted fw-semibold">Jumlah</dt><dd class="col-sm-7">Rp {{ number_format($order->payment->amount, 0, ',', '.') }}</dd>
                    <dt class="col-sm-5 text-muted fw-semibold">Diverifikasi oleh</dt><dd class="col-sm-7">{{ $order->payment->verifier?->name ?? '-' }}</dd>
                    <dt class="col-sm-5 text-muted fw-semibold">Waktu verifikasi</dt><dd class="col-sm-7">{{ $order->payment->verified_at?->format('d M Y H:i') ?? '-' }}</dd>
                    @if ($order->payment->rejection_reason)
                        <dt class="col-sm-5 text-muted fw-semibold">Alasan ditolak</dt><dd class="col-sm-7">{{ $order->payment->rejection_reason }}</dd>
                    @endif
                </dl>
            @else
                <p class="text-muted mb-0">Belum ada data pembayaran.</p>
            @endif
        </div>
    </div>
</div>
@endsection
