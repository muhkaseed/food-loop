@extends('layouts.base')

@section('body')
<div class="container-fluid fl-auth">
    <div class="row min-vh-100">
        <aside class="col-lg-5 fl-auth-side d-none d-lg-flex flex-column justify-content-between p-5">
            <a href="{{ route('home') }}" class="text-decoration-none"><x-logo :size="44" /></a>
            <div>
                <h2 class="display-6 fw-bold mb-3">Makanan layak,<br>harga terjangkau.</h2>
                <p class="mb-4" style="color: rgba(255,255,255,.8)">Beli makanan dan minuman surplus dari toko terdekat, lalu ambil langsung di toko.</p>
                <ul class="list-unstyled mb-0">
                    <li><i class="bi bi-check-circle-fill"></i> Hemat dengan harga diskon</li>
                    <li><i class="bi bi-check-circle-fill"></i> Bantu kurangi sampah makanan</li>
                    <li><i class="bi bi-check-circle-fill"></i> Pembayaran QRIS atau cash di toko</li>
                </ul>
            </div>
            <small style="color: rgba(255,255,255,.6)">&copy; {{ date('Y') }} FOOD LOOP</small>
        </aside>
        <section class="col-lg-7 d-flex align-items-center justify-content-center p-3 p-md-5">
            <div class="fl-auth-form">
                <a href="{{ route('home') }}" class="text-decoration-none d-lg-none d-inline-block mb-4"><x-logo /></a>
                <x-flash />
                @yield('content')
            </div>
        </section>
    </div>
</div>
@endsection
