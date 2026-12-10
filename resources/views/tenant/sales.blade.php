@extends('layouts.dashboard')
@section('title', 'Riwayat Penjualan')
@section('heading', 'Riwayat Penjualan')

@section('content')
<form method="GET" class="fl-filter row g-2 align-items-end mb-4">
    <div class="col-md-4"><label for="from" class="form-label small">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
    <div class="col-md-4">
        <label for="to" class="form-label small">Sampai tanggal</label>
        <input type="date" id="to" name="to" value="{{ $to->toDateString() }}" class="form-control @error('to') is-invalid @enderror">
        @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 d-grid"><button class="btn btn-fl">Tampilkan</button></div>
</form>

<div class="row g-3 mb-4">
    @foreach ([['Pesanan selesai', $orderCount, 'bi-bag-check'], ['Produk terjual', $itemsSold, 'bi-basket'], ['Total penjualan', 'Rp '.number_format($revenue, 0, ',', '.'), 'bi-cash-coin']] as [$label, $value, $icon])
        <div class="col-md-4">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center">
                <div><div class="text-muted small mb-1">{{ $label }}</div><div class="num" style="font-size:1.6rem">{{ $value }}</div></div>
                <div class="icon"><i class="bi {{ $icon }}"></i></div>
            </div>
        </div>
    @endforeach
</div>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Customer</th><th class="text-end">Total</th><th>Tanggal</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="fw-bold">{{ $order->order_code }}</td>
                    <td>{{ $order->user->name }}</td>
                    <td class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                    <td class="text-end"><a href="{{ route('tenant.orders.show', $order) }}" class="btn btn-sm btn-outline-fl">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="fl-empty">Belum ada penjualan selesai pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
