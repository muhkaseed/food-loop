@extends('layouts.dashboard')
@section('title', 'Data Tenant')
@section('heading', 'Data Tenant')

@section('content')
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-6"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama toko, kota, pemilik, atau email"></div>
    <div class="col-md-4">
        <select name="status" class="form-select">
            @foreach (['all' => 'Semua status', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'] as $k => $l)
                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Toko</th><th>Pemilik</th><th>Kota</th><th class="text-center">Produk</th><th class="text-center">Pesanan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($tenants as $tenant)
                <tr>
                    <td class="fw-bold">{{ $tenant->store_name }}</td>
                    <td>{{ $tenant->user->name }}<br><small class="text-muted">{{ $tenant->user->email }}</small></td>
                    <td>{{ $tenant->city }}</td>
                    <td class="text-center">{{ $tenant->products_count }}</td>
                    <td class="text-center">{{ $tenant->orders_count }}</td>
                    <td><x-status-badge :status="$tenant->verification_status" /></td>
                    <td class="text-end"><a href="{{ route('admin.tenants.show', $tenant) }}" class="btn btn-sm btn-outline-fl">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="fl-empty">Tidak ada tenant yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tenants->links() }}</div>
@endsection
