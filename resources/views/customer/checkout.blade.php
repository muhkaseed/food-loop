@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
<a href="{{ route('cart.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali ke keranjang</a>
<h1 class="h3 mb-4">Checkout — {{ $tenant->store_name }}</h1>

<form method="POST" action="{{ route('checkout.store', $tenant) }}" novalidate>
    @csrf
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="fl-card p-4 mb-4">
                <h2 class="h6 mb-3">Jadwal pengambilan</h2>
                <label for="pickup_date" class="form-label">Kapan Anda mengambil pesanan?</label>
                <input type="datetime-local" id="pickup_date" name="pickup_date"
                       value="{{ old('pickup_date', $defaultPickup->format('Y-m-d\TH:i')) }}"
                       min="{{ $lower->format('Y-m-d\TH:i') }}" max="{{ $upper->format('Y-m-d\TH:i') }}"
                       class="form-control @error('pickup_date') is-invalid @enderror" required>
                @error('pickup_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Tersedia {{ $lower->format('d M Y H:i') }} – {{ $upper->format('d M Y H:i') }}.</div>
                <div class="small text-muted mt-2"><i class="bi bi-geo-alt"></i> Ambil di: {{ $tenant->address }}</div>
                <label for="notes" class="form-label mt-3">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="fl-card p-4">
                <h2 class="h6 mb-3">Metode pembayaran</h2>
                @error('payment_method') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                <label class="fl-pay mb-2 {{ $qris ? '' : 'off' }}">
                    <input type="radio" name="payment_method" value="qris" @checked(old('payment_method') === 'qris') @disabled(! $qris)>
                    <span><strong>QRIS</strong><small class="d-block text-muted">{{ $qris ? 'Bayar lewat QRIS toko, lalu unggah bukti pembayaran. Batas bayar '.\App\Http\Controllers\Customer\CheckoutController::EXPIRE_QRIS_MINUTES.' menit.' : 'Toko ini belum mengaktifkan QRIS.' }}</small></span>
                </label>
                <label class="fl-pay">
                    <input type="radio" name="payment_method" value="cash_at_store" @checked(old('payment_method') === 'cash_at_store')>
                    <span><strong>Cash di toko</strong><small class="d-block text-muted">Bayar tunai saat mengambil pesanan. Batas pengambilan {{ \App\Http\Controllers\Customer\CheckoutController::EXPIRE_CASH_MINUTES / 60 }} jam setelah pesan.</small></span>
                </label>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="fl-card p-4 fl-sticky">
                <h2 class="h6 mb-3">Ringkasan pesanan</h2>
                @foreach ($lines as $l)
                    <div class="d-flex justify-content-between small mb-2">
                        <span>{{ $l->product->name }} <span class="text-muted">× {{ $l->quantity }}</span></span>
                        <span class="fw-semibold">Rp {{ number_format($l->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3"><strong>Total</strong><span class="fl-price fs-4">Rp {{ number_format($total, 0, ',', '.') }}</span></div>
                <button class="btn btn-fl w-100">Buat Pesanan</button>
                <div class="small text-muted mt-2">Harga dan stok dicek ulang oleh sistem saat pesanan dibuat.</div>
            </div>
        </div>
    </div>
</form>
@endsection
