@extends('layouts.dashboard')
@section('title', 'Detail Customer')
@section('heading', 'Detail Customer')

@section('content')
<a href="{{ route('admin.customers.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="fl-card p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h2 class="h5 mb-0">{{ $customer->name }}</h2>
                <x-badge :value="$customer->account_status" kind="account" />
            </div>
            <dl class="row mb-4">
                <dt class="col-sm-4 text-muted fw-semibold">Email</dt><dd class="col-sm-8">{{ $customer->email }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Telepon</dt><dd class="col-sm-8">{{ $customer->phone ?: '-' }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Terdaftar</dt><dd class="col-sm-8">{{ $customer->created_at->format('d M Y H:i') }}</dd>
                <dt class="col-sm-4 text-muted fw-semibold">Pesanan</dt><dd class="col-sm-8">{{ $orderCount }}</dd>
            </dl>
            @if ($customer->isActive())
                <form method="POST" action="{{ route('admin.customers.suspend', $customer) }}" data-confirm="Nonaktifkan akun {{ $customer->name }}? Customer tidak akan bisa login.">
                    @csrf <button class="btn btn-outline-danger w-100"><i class="bi bi-slash-circle me-1"></i> Nonaktifkan Akun</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.customers.activate', $customer) }}">
                    @csrf <button class="btn btn-fl w-100"><i class="bi bi-check-circle me-1"></i> Aktifkan Akun</button>
                </form>
            @endif
        </div>
    </div>
    <div class="col-lg-7">
        <div class="fl-card">
            <div class="p-3 border-bottom"><h3 class="h6 mb-0">10 pesanan terakhir</h3></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Kode</th><th>Toko</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="fw-bold">{{ $order->order_code }}</a></td>
                            <td>{{ $order->tenant->store_name }}</td>
                            <td class="text-end">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td><x-badge :value="$order->order_status" kind="order" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="fl-empty">Belum ada pesanan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
