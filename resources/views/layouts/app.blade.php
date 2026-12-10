@extends('layouts.base')

@section('body')
<nav class="navbar navbar-expand-lg fl-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}"><x-logo /></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">Jelajahi Produk</a></li>
            </ul>
            <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center">
                @if (($navIsShopper ?? true))
                    <a href="{{ route('cart.index') }}" class="btn btn-outline-fl position-relative"><i class="bi bi-cart3 me-1"></i> Keranjang
                        @if (($navCartCount ?? 0) > 0)<span class="badge rounded-pill fl-count">{{ $navCartCount }}</span>@endif
                    </a>
                @endif
                @auth
                    @if (auth()->user()->isCustomer())
                        <a href="{{ route('customer.notifications.index') }}" class="btn btn-outline-fl position-relative" aria-label="Notifikasi"><i class="bi bi-bell"></i>
                            @if (($navUnread ?? 0) > 0)<span class="badge rounded-pill fl-count">{{ $navUnread }}</span>@endif
                        </a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-fl"><i class="bi bi-grid me-1"></i> Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-fl w-100"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
                    </form>
                @else
                    <a href="{{ route('register.tenant') }}" class="nav-link fl-nav-sell">Jual di FOOD LOOP</a>
                    <a href="{{ route('login') }}" class="btn btn-outline-fl">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-fl">Daftar</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    <x-flash />
    @yield('content')
</main>

<footer class="fl-footer border-top mt-5 py-4 bg-white">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
        <span>&copy; {{ date('Y') }} FOOD LOOP — Save Food. Save Money.</span>
        <span>Marketplace makanan &amp; minuman surplus. Ambil langsung di toko.</span>
    </div>
</footer>
@endsection
