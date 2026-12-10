<ul class="nav fl-subnav mb-4">
    @foreach ([
        ['customer.dashboard', 'customer.dashboard', 'bi-grid', 'Ringkasan'],
        ['customer.orders.index', 'customer.orders.*', 'bi-receipt', 'Pesanan'],
        ['customer.notifications.index', 'customer.notifications.*', 'bi-bell', 'Notifikasi'],
        ['customer.profile.edit', 'customer.profile.*', 'bi-person', 'Profil'],
    ] as [$route, $pattern, $icon, $label])
        <li class="nav-item"><a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}"><i class="bi {{ $icon }}"></i> {{ $label }}</a></li>
    @endforeach
</ul>
