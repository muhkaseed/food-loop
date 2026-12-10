@props(['value', 'kind' => 'order'])
@php
    $maps = [
        'order' => ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Disiapkan', 'ready_for_pickup' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa'],
        'payment' => ['unpaid' => 'Belum dibayar', 'waiting_verification' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'rejected' => 'Ditolak', 'refunded' => 'Dikembalikan'],
        'product' => ['active' => 'Aktif', 'sold_out' => 'Habis', 'expired' => 'Kedaluwarsa', 'inactive' => 'Nonaktif'],
        'account' => ['active' => 'Aktif', 'suspended' => 'Ditangguhkan'],
    ];
    $classes = [
        'pending' => 'pending', 'confirmed' => 'info', 'preparing' => 'info', 'ready_for_pickup' => 'info', 'waiting_verification' => 'info',
        'completed' => 'good', 'paid' => 'good', 'active' => 'good',
        'cancelled' => 'bad', 'expired' => 'bad', 'rejected' => 'bad',
        'unpaid' => 'muted', 'sold_out' => 'muted', 'inactive' => 'muted', 'refunded' => 'muted', 'suspended' => 'muted',
    ];
@endphp
<span class="fl-badge {{ $classes[$value] ?? 'muted' }}">{{ $maps[$kind][$value] ?? $value }}</span>
