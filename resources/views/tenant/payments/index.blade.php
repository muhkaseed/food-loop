@extends('layouts.dashboard')
@section('title', 'Verifikasi Pembayaran')
@section('heading', 'Verifikasi Pembayaran')

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    @foreach (['waiting' => ['QRIS menunggu verifikasi', $counts['waiting']], 'cash' => ['Cash belum diterima', $counts['cash']], 'done' => ['Riwayat', null]] as $key => [$label, $count])
        <li class="nav-item">
            <a class="nav-link {{ $tab === $key ? 'active' : '' }}" style="{{ $tab === $key ? 'background:var(--fl-green)' : 'color:var(--fl-green)' }}" href="{{ route('tenant.payments.index', ['tab' => $key]) }}">
                {{ $label }} @if ($count) <span class="badge bg-warning text-dark ms-1">{{ $count }}</span> @endif
            </a>
        </li>
    @endforeach
</ul>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode pesanan</th><th>Customer</th><th class="text-end">Jumlah</th><th>Status bayar</th><th>Dibuat</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="fw-bold">{{ $order->order_code }}</td>
                    <td>{{ $order->user->name }}</td>
                    <td class="text-end">Rp {{ number_format($order->payment->amount, 0, ',', '.') }}</td>
                    <td><x-badge :value="$order->payment->payment_status" kind="payment" /></td>
                    <td>{{ $order->created_at->format('d M H:i') }}</td>
                    <td class="text-end"><a href="{{ route('tenant.orders.show', $order) }}" class="btn btn-sm btn-outline-fl">{{ $tab === 'done' ? 'Lihat' : 'Periksa' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="fl-empty">Tidak ada pembayaran pada tab ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
