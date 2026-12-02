@props(['name'])

<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('pulse')
            <path d="M3 12h4l3-7 4 14 3-7h4"/>
            @break
        @case('arrow')
            <path d="M4 12h15m-6-6 6 6-6 6"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"/>
            @break
        @case('check')
            <path d="m5 12 4 4L19 6"/>
            @break
        @case('shield')
            <path d="M12 22s7-3 7-9V6l-7-3-7 3v7c0 6 7 9 7 9Z"/><path d="m9 12 2 2 4-4"/>
            @break
        @case('building')
            <path d="M4 21V7l8-4v18m0-11h8v11M2 21h20M8 9h.01M8 13h.01M8 17h.01m8-3h.01m0 3h.01"/>
            @break
        @case('briefcase')
            <rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18m-11 0v2h4v-2"/>
            @break
        @case('users')
            <circle cx="9" cy="8" r="3"/><path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2M16 5a3 3 0 0 1 0 6m2 3a4 4 0 0 1 3 4v2"/>
            @break
        @case('list')
            <rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h4"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4m8-4v4m-7 8h6"/>
            @break
        @case('checklist')
            <rect x="5" y="3" width="14" height="18" rx="2"/><path d="m8 11 2 2 5-5m-6 9h6"/>
            @break
        @case('chart')
            <path d="M4 4v16h16M8 16v-4m4 4V8m4 8V5"/>
            @break
        @case('book')
            <path d="M12 6v15M3 4h4a5 5 0 0 1 5 5 5 5 0 0 1 5-5h4v15h-4a5 5 0 0 0-5 2 5 5 0 0 0-5-2H3Z"/>
            @break
        @case('sparkles')
            <path d="M9 3l1.7 5.3L16 10l-5.3 1.7L9 17l-1.7-5.3L2 10l5.3-1.7L9 3Zm9 9 1 2.8 3 1.2-3 1-1 3-1-3-3-1 3-1.2 1-2.8Z"/>
            @break
        @case('home')
            <path d="m3 10 9-7 9 7v10H3Zm6 10v-6h6v6"/>
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('alert')
            <path d="m12 3 10 17H2L12 3Z"/><path d="M12 9v4m0 3h.01"/>
            @break
        @case('logout')
            <path d="M10 4H4v16h6m4-12 4 4-4 4m-5-4h9"/>
            @break
        @case('phone')
            <rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18h2"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('chevron')
            <path d="m9 6 6 6-6 6"/>
            @break
        @case('download')
            <path d="M12 3v12m-4-4 4 4 4-4M4 17v4h16v-4"/>
            @break
        @case('print')
            <path d="M6 8V3h12v5M6 17H3V8h18v9h-3M6 13h12v8H6Z"/>
            @break
    @endswitch
</svg>
