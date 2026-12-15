<svg class="pr-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
@switch($name)
    @case('shield') <path d="m12 3 8 3v6c0 5-4 8-8 10-4-2-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/> @break
    @case('lock') <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/> @break
    @case('plus') <path d="M12 5v14M5 12h14"/> @break
    @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/> @break
    @case('edit') <path d="m14 5 5 5M4 20l2-6L16 4a2 2 0 0 1 3 3L9 17z"/> @break
    @case('key') <circle cx="8" cy="15" r="4"/><path d="m11 12 9-9 1 1-2 2 1 1-2 2-1-1-4 4"/> @break
    @case('eye') <path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/> @break
    @case('back') <path d="m12 5-7 7 7 7M5 12h15"/> @break
    @case('power') <path d="M12 3v8M6.5 5.5a8 8 0 1 0 11 0"/> @break
    @case('grid') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
    @case('chart') <path d="M11 3a9 9 0 1 0 10 10H11z"/><path d="M14 3v7h7a9 9 0 0 0-7-7Z"/> @break
    @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/> @break
    @case('link') <path d="M10 13a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2M14 11a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2"/> @break
    @case('folder') <path d="M3 7V5h6l3 3h9v12H3z"/> @break
    @case('users') <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M16 4a4 4 0 0 1 0 8M20 21v-2a4 4 0 0 0-3-4"/><circle cx="10" cy="8" r="4"/> @break
    @default <circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/>
@endswitch
</svg>
