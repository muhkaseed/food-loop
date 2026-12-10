@props(['size' => 36, 'tagline' => true])
<span class="fl-brand">
    <svg viewBox="0 0 48 48" width="{{ $size }}" height="{{ $size }}" role="img" aria-label="Logo FOOD LOOP">
        <rect width="48" height="48" rx="12" fill="#174D35"/>
        <path d="M16 37V13h17M16 25h11" fill="none" stroke="#A3D65C" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M34 23c0 7-4.5 11.5-11 11.5 0-7 4.5-11.5 11-11.5z" fill="#ffffff"/>
    </svg>
    <span>FOOD LOOP @if($tagline)<small>Save Food. Save Money.</small>@endif</span>
</span>
