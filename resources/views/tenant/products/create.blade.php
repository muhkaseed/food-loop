@extends('layouts.dashboard')
@section('title', 'Tambah Produk')
@section('heading', 'Tambah Produk')

@section('content')
<a href="{{ route('tenant.products.index') }}" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="fl-card p-4">
    <form method="POST" action="{{ route('tenant.products.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('tenant.products._form')
        <button class="btn btn-fl mt-4">Simpan Produk</button>
    </form>
</div>
@endsection
