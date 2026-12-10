@props(['name'])

<svg class="panel-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    @switch($name)
        @case('home')
            <path d="m2 11 10-9 10 9M5 9v12h5v-7h4v7h5V9"/>
            @break
        @case('headset')
            <path d="M3 14v-2a9 9 0 0 1 18 0v2m-1 4a5 5 0 0 1-5 4h-3"/>
            <rect x="2" y="12" width="4" height="6" rx="1.5"/><rect x="18" y="12" width="4" height="6" rx="1.5"/>
            @break
        @case('box')
            <path d="m12 2 9 5v10l-9 5-9-5V7l9-5Zm0 10v10M3 7l9 5 9-5"/>
            @break
        @case('cart')
            <path d="M1 3h3l4 13h12l3-10H5"/><circle cx="9" cy="21" r="1.5"/><circle cx="19" cy="21" r="1.5"/>
            @break
        @case('coins')
            <ellipse cx="16" cy="4.5" rx="6" ry="2.5"/>
            <path d="M10 4.5v7m12-7v12c0 1.4-2.7 2.5-6 2.5h-2m8-10c0 1.4-2.7 2.5-6 2.5m6 1.5c0 1.4-2.7 2.5-6 2.5h-2"/>
            <ellipse cx="8" cy="14" rx="6" ry="2.5"/><path d="M2 14v6c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5v-6M2 17c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5"/>
            @break
        @case('chart')
            <path d="M4 20v-5m8 5V9m8 11V4" stroke-width="3.2"/>
            @break
        @case('organization')
            <circle cx="12" cy="7" r="3"/><path d="M6 21v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3m-16 0v-2a4 4 0 0 1 3-4m17 6v-2a4 4 0 0 0-3-4M5 5a3 3 0 0 0 0 5m14-5a3 3 0 0 1 0 5"/>
            @break
        @case('reports')
            <path d="M5 2h9l5 5v15H5zM14 2v6h5M8 12h8m-8 4h8"/>
            @break
        @case('settings')
            <path d="M9.5 3h5l.6 2.7 2.4 1.4 2.6-.8 2.5 4.4-2 1.9v2.8l2 1.9-2.5 4.4-2.6-.8-2.4 1.4h-6.2l-2.4-1.4-2.6.8-2.5-4.4 2-1.9v-2.8l-2-1.9 2.5-4.4 2.6.8 2.4-1.4.6-2.7Z" transform="translate(1 0) scale(.92)"/>
            <circle cx="12" cy="12" r="3"/>
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 6-2 8-3 9h18c-1-1-3-3-3-9m-8 12a2 2 0 0 0 4 0"/>
            @break
        @case('chevron')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('logout')
            <path d="M13 5H4v14h9m-3-7h11m-4-4 4 4-4 4"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('user')
            <circle cx="12" cy="7" r="4"/><path d="M4 22v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
    @endswitch
</svg>
