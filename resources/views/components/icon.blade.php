@props(['name', 'class' => 'size-5'])

<svg {{ $attributes->class($class) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('home')
        @case('dashboard')
            <rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>
            @break
        @case('patients')
        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            @break
        @case('visits')
            <path d="M8 3v4m8-4v4M4 11h16"/><rect x="3" y="5" width="18" height="16" rx="2"/><path d="m9 16 2 2 4-4"/>
            @break
        @case('queue')
        @case('ticket')
            <path d="M4 7V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4v-2a2 2 0 0 0 0-4Z"/><path d="M9 8h.01M9 12h.01M9 16h.01M14 8h3m-3 4h3m-3 4h3"/>
            @break
        @case('reports')
        @case('chart')
            <path d="M3 3v18h18"/><rect x="7" y="11" width="3" height="6" rx="1"/><rect x="13" y="7" width="3" height="10" rx="1"/><rect x="19" y="4" width="2" height="13" rx="1"/>
            @break
        @case('audit')
        @case('activity')
            <path d="M3 12h4l3-8 4 16 3-8h4"/>
            @break
        @case('settings')
            <path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.6-1.4-2.4 1.4-1.1A7 7 0 0 1 7 13.2l-1.8-.3v-2.8l1.8-.3a8 8 0 0 1 .7-1.7L6.6 7l1.4-2.4 1.7.6a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.6L21.4 7 20 8.1a8 8 0 0 1 .7 1.7l1.8.3v2.8l-1.8.3a8 8 0 0 1-1.3 1.8Z"/>
            @break
        @case('departments')
        @case('building')
            <path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4"/>
            @break
        @case('counters')
            <path d="M4 4h16v6H4zM4 14h16v6H4zM8 7h.01M8 17h.01M12 7h5m-5 10h5"/>
            @break
        @case('doctors')
            <path d="M8 3v5a4 4 0 0 0 8 0V3M6 3h4m4 0h4M12 12v3a4 4 0 1 0 4 4"/><circle cx="19" cy="19" r="2"/>
            @break
        @case('schedules')
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18m-13 4h.01M12 15h.01M16 15h.01M8 18h.01"/>
            @break
        @case('password')
        @case('shield')
            <rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3"/>
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('close')
            <path d="m18 6-12 12M6 6l12 12"/>
            @break
        @case('collapse')
            <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18m10-12-3 3 3 3"/>
            @break
        @case('expand')
            <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18m6-12 3 3-3 3"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
            @break
        @case('command')
            <path d="M9 8V5a3 3 0 1 0-3 3h12a3 3 0 1 0-3-3v14a3 3 0 1 0 3-3H6a3 3 0 1 0 3 3V8Z"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
            @break
        @case('moon')
            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
            @break
        @case('monitor')
            <rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/>
            @break
        @case('arrow-up-right')
            <path d="M7 17 17 7M7 7h10v10"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('check')
            <path d="m5 12 4 4L19 6"/>
            @break
        @case('alert')
            <path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>
            @break
        @case('sparkles')
            <path d="m12 3 1.7 5.3L19 10l-5.3 1.7L12 17l-1.7-5.3L5 10l5.3-1.7L12 3ZM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15ZM5 3l.6 1.4L7 5l-1.4.6L5 7l-.6-1.4L3 5l1.4-.6L5 3Z"/>
            @break
        @case('arrow-right')
            <path d="M5 12h14m-7-7 7 7-7 7"/>
            @break
        @case('plus')
            <path d="M12 5v14m-7-7h14"/>
            @break
        @case('check-circle')
            <path d="M21 11.1V12a9 9 0 1 1-5.3-8.2"/><path d="m9 11 3 3 9-9"/>
            @break
        @default
            <circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>
    @endswitch
</svg>
