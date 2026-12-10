@extends('layouts.app')
@section('title', 'Pesanan '.$order->order_code)

@section('content')
@php
    $payment = $order->payment;
    $qris = $order->payment_method === 'qris';
    $canUpload = $qris && $order->order_status === 'pending' && in_array($payment->payment_status, ['unpaid', 'rejected'], true);
    $qrisMethod = $payment->paymentMethod;
@endphp
<a href="{{ route('customer.orders.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali ke pesanan</a>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="fl-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                <div><h1 class="h5 mb-1">{{ $order->order_code }}</h1><div class="small text-muted">{{ $order->tenant->store_name }}</div></div>
                <div class="d-flex gap-2 flex-wrap"><x-badge :value="$order->order_status" kind="order" /><x-badge :value="$payment->payment_status" kind="payment" /></div>
            </div>
            @if (! in_array($order->order_status, ['cancelled', 'expired']))
                <div class="fl-code mb-3">
                    <div class="small text-muted">Kode pengambilan — tunjukkan ke toko</div>
                    <div class="fl-code-val">{{ $order->pickup_code }}</div>
                </div>
            @endif
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Metode bayar</dt><dd class="col-sm-8">{{ $qris ? 'QRIS' : 'Cash di toko' }}</dd>
                <dt class="col-sm-4 text-muted">Jadwal ambil</dt><dd class="col-sm-8">{{ $order->pickup_date?->format('d M Y H:i') ?? '-' }}</dd>
                <dt class="col-sm-4 text-muted">Lokasi ambil</dt><dd class="col-sm-8">{{ $order->tenant->address }}</dd>
                @if ($order->order_status === 'pending' && $order->expires_at)
                    <dt class="col-sm-4 text-muted">Batas waktu</dt><dd class="col-sm-8">{{ $order->expires_at->format('d M Y H:i') }}</dd>
                @endif
                @if ($order->notes)<dt class="col-sm-4 text-muted">Catatan</dt><dd class="col-sm-8">{{ $order->notes }}</dd>@endif
            </dl>
        </div>

        <div class="fl-card">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Produk dipesan</h2></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Produk</th><th class="text-center">Jml</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr><td>{{ $item->product_name }}</td><td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end">Rp {{ number_format($item->discount_price, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td></tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="fl-card p-4">
            <h2 class="h6 mb-3">Pembayaran</h2>
            @if (! $qris)
                @if ($payment->payment_status === 'paid')
                    <div class="alert alert-success mb-0">Pembayaran sudah dikonfirmasi toko.</div>
                @elseif (in_array($order->order_status, ['cancelled', 'expired']))
                    <div class="alert alert-secondary mb-0">Pesanan ini sudah tidak aktif.</div>
                @else
                    <p class="mb-0">Bayar <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> tunai di toko saat mengambil pesanan. Toko akan mengonfirmasi pembayaran Anda.</p>
                @endif
            @else
                @if ($payment->payment_status === 'paid')
                    <div class="alert alert-success">Pembayaran QRIS sudah diverifikasi toko.</div>
                @elseif (in_array($order->order_status, ['cancelled', 'expired']))
                    <div class="alert alert-secondary">Pesanan ini sudah tidak aktif, pembayaran tidak dapat dilakukan.</div>
                @else
                    @if ($payment->payment_status === 'waiting_verification')
                        <div class="alert alert-info"><i class="bi bi-hourglass-split"></i> Bukti pembayaran terkirim. Menunggu verifikasi toko.</div>
                    @elseif ($payment->payment_status === 'rejected')
                        <div class="alert alert-danger"><strong>Bukti pembayaran ditolak.</strong><br>{{ $payment->rejection_reason ?: 'Silakan unggah bukti yang benar.' }}</div>
                    @endif

                    @if ($canUpload)
                        <p class="small">1. Scan QRIS di bawah dan bayar <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>.</p>
                        @if ($qrisMethod)
                            <img src="{{ asset('storage/'.$qrisMethod->qris_image) }}" alt="QRIS {{ $order->tenant->store_name }}" class="fl-photo mb-2" style="max-width:320px;aspect-ratio:auto">
                            @if ($qrisMethod->account_name)<div class="small text-muted mb-3">a.n. {{ $qrisMethod->account_name }}</div>@endif
                        @else
                            <div class="alert alert-warning small">QRIS toko tidak tersedia. Hubungi toko.</div>
                        @endif
                        <p class="small mb-2">2. Unggah bukti pembayaran (JPG/PNG/WEBP, maks 2 MB).</p>
                        <form method="POST" action="{{ route('customer.orders.proof.store', $order) }}" enctype="multipart/form-data" novalidate>
                            @csrf
                            <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" class="form-control @error('proof') is-invalid @enderror" data-preview="#proofPreview" required>
                            @error('proof') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <img id="proofPreview" class="fl-photo mt-2 d-none" alt="Pratinjau bukti" style="max-width:240px">
                            <button class="btn btn-fl w-100 mt-3">Kirim Bukti Pembayaran</button>
                        </form>
                    @elseif ($payment->proof_image)
                        <a href="{{ route('customer.orders.proof', $order) }}" target="_blank" class="btn btn-outline-fl btn-sm"><i class="bi bi-image"></i> Lihat bukti saya</a>
                    @endif
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
