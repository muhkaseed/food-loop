@extends('layouts.dashboard')
@section('title', 'Ubah Produk')
@section('heading', 'Ubah Produk')

@section('content')
<a href="{{ route('tenant.products.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="fl-card p-4">
    <form method="POST" action="{{ route('tenant.products.update', $product) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('tenant.products._form')
        <button class="btn btn-fl mt-4">Simpan Perubahan</button>
    </form>
</div>
@endsection
