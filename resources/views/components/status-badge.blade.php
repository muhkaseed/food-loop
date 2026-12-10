@props(['status'])
@php
    $labels = ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'];
    $icons = ['pending' => 'bi-hourglass-split', 'approved' => 'bi-patch-check-fill', 'rejected' => 'bi-x-circle-fill', 'suspended' => 'bi-slash-circle-fill'];
@endphp
<span class="fl-badge {{ $status }}"><i class="bi {{ $icons[$status] ?? 'bi-circle' }}"></i>{{ $labels[$status] ?? $status }}</span>
