@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<h1 class="h3 mb-3">Akun Saya</h1>
@include('partials.customer-nav')

<div class="fl-card">
    @forelse ($notifications as $n)
        <div class="p-3 border-bottom d-flex gap-3 {{ ($unreadSnapshot[$n->id] ?? false) ? 'fl-unread' : '' }}">
            <div class="icon-circle"><i class="bi bi-bell"></i></div>
            <div>
                <div class="fw-bold">{{ $n->title }} @if ($unreadSnapshot[$n->id] ?? false)<span class="fl-badge info ms-1">Baru</span>@endif</div>
                <div class="small">{{ $n->message }}</div>
                <div class="small text-muted">{{ $n->created_at->diffForHumans() }}</div>
            </div>
        </div>
    @empty
        <div class="fl-empty"><i class="bi bi-bell fs-1 d-block mb-2"></i>Belum ada notifikasi.</div>
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
