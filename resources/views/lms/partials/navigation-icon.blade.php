<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
            @break
        @case('pengguna')
        @case('aslab')
            <circle cx="9" cy="8" r="3"/><path d="M3.5 20v-2a5.5 5.5 0 0 1 11 0v2M17 11a3 3 0 1 0-1-5.8M17 14a5 5 0 0 1 3.5 4.8V20"/>
            @break
        @case('mata-kuliah')
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 1 4 17.5zM4 17.5A2.5 2.5 0 0 1 6.5 15H20M8 7h8M8 10h6"/>
            @break
        @case('kelas')
        @case('penugasan')
            <rect x="3" y="5" width="18" height="15" rx="2"/><path d="M8 5V3M16 5V3M3 10h18M8 15h3M14 15h2"/>
            @break
        @case('enrollment')
            <path d="M4 5h12v16H4zM8 9h4M8 13h4M17 11l2 2 3-3"/>
            @break
        @case('bantuan')
            <circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4.1 1.9c-1 .8-1.6 1.1-1.6 2.6M12 17h.01"/>
            @break
        @case('tugas')
            <path d="M8 4h10a2 2 0 0 1 2 2v14H6V6a2 2 0 0 1 2-2zM9 9h7M9 13h7M9 17h4M3 8v11a2 2 0 0 0 2 2h12"/>
            @break
        @case('materi')
            <path d="M12 6c-2-1.5-5-2-9-1v14c4-1 7-.5 9 1.5 2-2 5-2.5 9-1.5V5c-4-1-7-.5-9 1.5zM12 6v14.5"/>
            @break
        @case('kuis')
            <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M9 10h6M9 14h6M9 18h3"/>
            @break
        @case('nilai')
        @case('rekap')
            <path d="M4 20V11M10 20V5M16 20v-8M22 20H2"/>
            @break
        @case('antrean')
            <path d="M4 6h16M4 12h12M4 18h8M18 15l3 3-3 3"/>
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
            @break
    @endswitch
</svg>
