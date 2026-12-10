@extends('layouts.dashboard')
@section('title', 'Detail Pesanan')
@section('heading', 'Detail Pesanan')

@php
    $payment = $order->payment;
    $nextLabels = ['pending' => 'Konfirmasi Pesanan', 'confirmed' => 'Mulai Siapkan', 'preparing' => 'Tandai Siap Diambil', 'ready_for_pickup' => 'Selesaikan Pesanan'];
    $next = \App\Models\Order::NEXT_STATUS[$order->order_status][0] ?? null;
    $paid = $payment?->payment_status === 'paid';
    $blockedReason = null;
    if ($next === 'confirmed' && $order->payment_method === 'qris' && ! $paid) { $blockedReason = 'Verifikasi pembayaran QRIS dulu sebelum mengonfirmasi pesanan.'; }
    if ($next === 'completed' && ! $paid) { $blockedReason = 'Konfirmasi pembayaran lunas dulu sebelum menyelesaikan pesanan.'; }
@endphp

@section('content')
<a href="{{ route('tenant.orders.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="fl-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h2 class="h5 mb-0">{{ $order->order_code }}</h2>
                <x-badge :value="$order->order_status" kind="order" />
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted fw-semibold">Customer</dt><dd class="col-sm-8">{{ $order->user->name }}<br><small class="text-muted">{{ $order->user->phone }}</small></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Metode bayar</dt><dd class="col-sm-8">{{ $order->payment_method === 'qris' ? 'QRIS' : 'Cash di toko' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Kode ambil</dt><dd class="col-sm-8"><code class="fs-6">{{ $order->pickup_code }}</code></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Jadwal ambil</dt><dd class="col-sm-8">{{ $order->pickup_date?->format('d M Y H:i') ?? '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Batas waktu</dt><dd class="col-sm-8">{{ $order->expires_at?->format('d M Y H:i') ?? '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Catatan</dt><dd class="col-sm-8">{{ $order->notes ?: '-' }}</dd>
            </dl>
        </div>
        <div class="fl-card mb-4">
            <div class="p-3 border-bottom"><h3 class="h6 mb-0">Produk dipesan</h3></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Produk</th><th class="text-center">Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr><td>{{ $item->product_name }}</td><td class="text-center">{{ $item->quantity }}</td><td class="text-end">Rp {{ number_format($item->discount_price, 0, ',', '.') }}</td><td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td></tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="fl-card p-4 mb-4">
            <h3 class="h6 mb-3">Proses pesanan</h3>
            @if ($order->isFinal())
                <p class="text-muted mb-0">Pesanan sudah berstatus akhir. Tidak ada tindakan lagi.</p>
            @else
                @if ($next)
                    <form method="POST" action="{{ route('tenant.orders.status', $order) }}">
                        @csrf <input type="hidden" name="status" value="{{ $next }}">
                        <button class="btn btn-fl w-100" @disabled($blockedReason)>{{ $nextLabels[$order->order_status] }}</button>
                    </form>
                    @if ($blockedReason) <div class="form-text text-warning-emphasis mt-1">{{ $blockedReason }}</div> @endif
                @endif
                @if (! $paid)
                    <form method="POST" action="{{ route('tenant.orders.status', $order) }}" data-confirm="Batalkan pesanan {{ $order->order_code }}? Stok akan dikembalikan." class="mt-2">
                        @csrf <input type="hidden" name="status" value="cancelled">
                        <button class="btn btn-outline-danger w-100">Batalkan Pesanan</button>
                    </form>
                @endif
            @endif
        </div>

        <div class="fl-card p-4">
            <h3 class="h6 mb-3">Pembayaran</h3>
            @if (! $payment)
                <p class="text-muted mb-0">Belum ada data pembayaran.</p>
            @else
                <dl class="row mb-3">
                    <dt class="col-sm-5 text-muted fw-semibold">Status</dt><dd class="col-sm-7"><x-badge :value="$payment->payment_status" kind="payment" /></dd>
                    <dt class="col-sm-5 text-muted fw-semibold">Jumlah</dt><dd class="col-sm-7">Rp {{ number_format($payment->amount, 0, ',', '.') }}</dd>
                    @if ($payment->verified_at)
                        <dt class="col-sm-5 text-muted fw-semibold">Diverifikasi</dt><dd class="col-sm-7">{{ $payment->verified_at->format('d M Y H:i') }}</dd>
                    @endif
                    @if ($payment->rejection_reason)
                        <dt class="col-sm-5 text-muted fw-semibold">Alasan ditolak</dt><dd class="col-sm-7">{{ $payment->rejection_reason }}</dd>
                    @endif
                </dl>

                @if ($payment->proof_image)
                    <div class="mb-3">
                        <div class="form-label">Bukti pembayaran</div>
                        <a href="{{ route('tenant.payments.proof', $order) }}" target="_blank" rel="noopener"><img src="{{ route('tenant.payments.proof', $order) }}" class="img-fluid rounded border" alt="Bukti pembayaran"></a>
                    </div>
                @endif

                @if (! $order->isFinal())
                    @if ($payment->payment_status === 'waiting_verification')
                        <p class="small text-muted">Pastikan dana benar-benar masuk melalui aplikasi merchant atau rekening Anda sebelum menyetujui.</p>
                        <form method="POST" action="{{ route('tenant.payments.approve', $order) }}" data-confirm="Dana sudah masuk dan pembayaran valid?" class="mb-3">
                            @csrf <button class="btn btn-fl w-100"><i class="bi bi-check-lg me-1"></i> Pembayaran Valid (Lunas)</button>
                        </form>
                        <form method="POST" action="{{ route('tenant.payments.reject', $order) }}" novalidate>
                            @csrf
                            <label for="rejection_reason" class="form-label">Alasan penolakan</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="2" class="form-control @error('rejection_reason') is-invalid @enderror" required>{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <button class="btn btn-outline-danger w-100 mt-2">Tolak Bukti</button>
                        </form>
                    @elseif ($payment->payment_status === 'unpaid' && $order->payment_method === 'cash_at_store')
                        <form method="POST" action="{{ route('tenant.payments.cash', $order) }}" data-confirm="Uang cash sudah diterima dari customer?">
                            @csrf <button class="btn btn-fl w-100"><i class="bi bi-cash-coin me-1"></i> Uang Cash Sudah Diterima</button>
                        </form>
                    @elseif ($payment->payment_status === 'unpaid')
                        <p class="text-muted small mb-0">Menunggu customer mengunggah bukti pembayaran QRIS.</p>
                    @elseif ($payment->payment_status === 'rejected')
                        <p class="text-muted small mb-0">Menunggu customer mengunggah ulang bukti pembayaran.</p>
                    @endif
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
