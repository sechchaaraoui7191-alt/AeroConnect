@props(['name'])
<svg {{ $attributes->class(['db-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('heart') <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/> @break
        @case('comment') <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('edit') <path d="m15 5 4 4M4 20l5-1L21 7a2.8 2.8 0 0 0-4-4L5 15l-1 5Z"/> @break
        @case('trash') <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/> @break
        @case('more') <circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/> @break
        @case('image') <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m21 15-6-6L3 21"/> @break
        @case('spark') <path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Z"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/> @break
        @case('bell') <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/> @break
        @case('logout') <path d="M9 3H4v18h5M14 7l5 5-5 5M8 12h12"/> @break
        @case('plane-takeoff') <path d="M3 21h18M4 13l5 2 11-7c2-1 0-3-2-2l-5 3-6-4-2 1 4 6-3 1-2-2-1 1 1 1Z"/> @break
        @case('plane-land') <path d="M3 21h18M4 7l3 6 12 4c3 1 3-2 1-3l-5-2-1-7-2-1-1 7-4-1-1-3H4Z"/> @break
        @case('plane') <path d="m22 12-8-3-3-7H9l1 7-6 1-2-2H1l2 4-2 4h1l2-2 6 1-1 7h2l3-7 8-3Z"/> @break
        @case('swap') <path d="M4 7h15l-4-4M20 17H5l4 4"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v5M17 3v5M3 11h18"/> @break
        @case('terminal') <path d="M4 21h16M7 21V8h10v13M5 8l7-5 7 5M10 12h4M10 16h4"/> @break
        @case('door') <path d="M4 21h16M7 21V3h10v18M13 12h.01"/> @break
        @case('users') <circle cx="9" cy="7" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 4a3 3 0 0 1 0 6M18 15a5 5 0 0 1 3 4v2"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('star') <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/> @break
        @case('map') <path d="m3 5 6-2 6 2 6-2v16l-6 2-6-2-6 2V5ZM9 3v16M15 5v16"/> @break
        @case('store') <path d="M4 10v11h16V10M3 6l2-3h14l2 3v4a3 3 0 0 1-4 0 3 3 0 0 1-5 0 3 3 0 0 1-5 0 3 3 0 0 1-4 0V6ZM3 6h18M9 21v-7h6v7"/> @break
        @case('help') <circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4.3 1.7C12.6 11.5 12 12 12 14M12 17h.01"/> @break
        @case('chevron') <path d="m9 5 7 7-7 7"/> @break
        @case('arrow') <path d="M4 12h16m-6-6 6 6-6 6"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
        @case('profile') <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/> @break
    @endswitch
</svg>
