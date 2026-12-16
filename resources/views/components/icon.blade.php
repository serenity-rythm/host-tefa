@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes }}>
@switch($name)
    @case('grid')<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>@break
    @case('server')<rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01"/>@break
    @case('cube')<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>@break
    @case('plus')<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>@break
    @case('receipt')<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>@break
    @case('users')<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14c2.7 0 4.5 1.8 4.5 4.5"/>@break
    @case('tag')<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.2"/>@break
    @case('user')<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-7 8-7s8 3 8 7"/>@break
    @case('logout')<path d="M9 4H5v16h4"/><path d="M16 8l4 4-4 4M20 12H9"/>@break
    @case('globe')<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>@break
    @case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
    @case('x')<path d="M6 6l12 12M18 6L6 18"/>@break
    @case('check')<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>@break
    @case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
    @case('alert')<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>@break
    @case('bolt')<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>@break
    @case('wallet')<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 15h2"/>@break
    @case('cpu')<rect x="6" y="6" width="12" height="12" rx="2"/><rect x="9.5" y="9.5" width="5" height="5"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>@break
    @case('memory')<rect x="2" y="8" width="20" height="8" rx="1.5"/><path d="M6 12h.01M10 12h.01M14 12h.01M18 12h.01M6 16v3M10 16v3M14 16v3M18 16v3"/>@break
    @case('disk')<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>@break
    @case('code')<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>@break
    @case('upload')<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/>@break
    @case('copy')<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 00-2-2H6a2 2 0 00-2 2v8a2 2 0 002 2h2"/>@break
    @case('refresh')<path d="M20 11a8 8 0 10-2.3 6M20 4v7h-7"/>@break
    @case('arrow')<path d="M5 12h14M13 6l6 6-6 6"/>@break
    @case('chart')<path d="M4 20V4M4 20h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/>@break
    @case('shield')<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>@break
    @case('edit')<path d="M4 20h4l10.5-10.5a2.12 2.12 0 00-3-3L5 17v3z"/><path d="M13 8l3 3"/>@break
    @case('trash')<path d="M3 6h18M8 6V3h8v3M6 6l1 15h10l1-15M10 10v7M14 10v7"/>@break
@endswitch
</svg>
