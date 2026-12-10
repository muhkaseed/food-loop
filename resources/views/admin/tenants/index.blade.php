@extends('layouts.dashboard')
@section('title', 'Verifikasi Tenant')
@section('heading', 'Verifikasi Tenant')

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan', 'all' => 'Semua'] as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $status === $key ? 'active' : '' }}" style="{{ $status === $key ? 'background:var(--fl-green)' : 'color:var(--fl-green)' }}" href="{{ route('admin.tenants.index', ['status' => $key]) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Toko</th><th>Pemilik</th><th>Kota</th><th>Terdaftar</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($tenants as $tenant)
                <tr>
                    <td class="fw-bold">{{ $tenant->store_name }}</td>
                    <td>{{ $tenant->user->name }}<br><small class="text-muted">{{ $tenant->user->email }}</small></td>
                    <td>{{ $tenant->city }}</td>
                    <td>{{ $tenant->created_at->format('d M Y H:i') }}</td>
                    <td><x-status-badge :status="$tenant->verification_status" /></td>
                    <td class="text-end"><a href="{{ route('admin.tenants.show', $tenant) }}" class="btn btn-sm btn-outline-fl">Periksa</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tenants->links() }}</div>
@endsection
