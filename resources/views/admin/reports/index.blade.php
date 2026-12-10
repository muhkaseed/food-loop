@extends('layouts.dashboard')
@section('title', 'Laporan')
@section('heading', 'Laporan')

@section('content')
<form method="GET" class="fl-filter row g-2 align-items-end mb-4">
    <div class="col-md-4">
        <label for="from" class="form-label small">Dari tanggal</label>
        <input type="date" id="from" name="from" value="{{ $from->toDateString() }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label for="to" class="form-label small">Sampai tanggal</label>
        <input type="date" id="to" name="to" value="{{ $to->toDateString() }}" class="form-control @error('to') is-invalid @enderror">
        @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 d-grid"><button class="btn btn-fl">Tampilkan</button></div>
</form>

<div class="row g-3 mb-4">
    @foreach ([
        ['Total pesanan', $totalOrders, 'bi-receipt'],
        ['Pendapatan terkonfirmasi', 'Rp '.number_format($revenue, 0, ',', '.'), 'bi-cash-coin'],
        ['Produk terjual (pesanan selesai)', $itemsSold, 'bi-bag-check'],
        ['Tenant baru', $newTenants, 'bi-shop'],
        ['Customer baru', $newCustomers, 'bi-people'],
    ] as [$label, $value, $icon])
        <div class="col-md-6 col-xl">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center h-100">
                <div><div class="text-muted small mb-1">{{ $label }}</div><div class="num" style="font-size:1.5rem">{{ $value }}</div></div>
                <div class="icon"><i class="bi {{ $icon }}"></i></div>
            </div>
        </div>
    @endforeach
</div>
<p class="text-muted small">Periode {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}. Pendapatan dihitung dari pembayaran yang sudah berstatus lunas (paid).</p>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="fl-card">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Pesanan per status</h2></div>
            <ul class="list-group list-group-flush">
                @foreach (['pending', 'confirmed', 'preparing', 'ready_for_pickup', 'completed', 'cancelled', 'expired'] as $st)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <x-badge :value="$st" kind="order" /> <strong>{{ $byStatus[$st] ?? 0 }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="fl-card mb-4">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Per tenant</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Toko</th><th class="text-center">Pesanan</th><th class="text-end">Pendapatan</th></tr></thead>
                    <tbody>
                    @forelse ($tenantRows as $row)
                        <tr><td>{{ $row->store_name }}</td><td class="text-center">{{ $row->orders_in_range }}</td><td class="text-end">Rp {{ number_format($row->revenue, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="fl-empty">Tidak ada transaksi pada periode ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="fl-card">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Produk terlaris (pesanan selesai)</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Produk</th><th class="text-center">Terjual</th><th class="text-end">Nilai</th></tr></thead>
                    <tbody>
                    @forelse ($topProducts as $row)
                        <tr><td>{{ $row->product_name }}</td><td class="text-center">{{ $row->qty }}</td><td class="text-end">Rp {{ number_format($row->total, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="fl-empty">Belum ada pesanan selesai pada periode ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
