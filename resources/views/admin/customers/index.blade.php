@extends('layouts.dashboard')
@section('title', 'Data Customer')
@section('heading', 'Data Customer')

@section('content')
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-6"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama, email, atau telepon"></div>
    <div class="col-md-4">
        <select name="status" class="form-select">
            @foreach (['all' => 'Semua status', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Telepon</th><th>Terdaftar</th><th class="text-center">Pesanan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td><strong>{{ $customer->name }}</strong><br><small class="text-muted">{{ $customer->email }}</small></td>
                    <td>{{ $customer->phone ?: '-' }}</td>
                    <td>{{ $customer->created_at->format('d M Y') }}</td>
                    <td class="text-center">{{ $customer->orders_count }}</td>
                    <td><x-badge :value="$customer->account_status" kind="account" /></td>
                    <td class="text-end"><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-fl">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="fl-empty">Belum ada customer.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
