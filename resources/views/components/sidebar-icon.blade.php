@props(['name'])
{{-- Lucide outline geometry; local SVGs keep navigation independent of a CDN/runtime. --}}
@php
    $paths = [
        'trophy' => 'M8 3h8v6a4 4 0 0 1-8 0V3 M8 5H4v3a4 4 0 0 0 4 4 M16 5h4v3a4 4 0 0 1-4 4 M12 13v5 M8 21h8 M9 18h6',
        'check' => 'm9 12 2 2 4-4 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
        'undo' => 'M3 10h11a7 7 0 0 1 7 7v4 M3 10l6-6 M3 10l6 6',
        'workflow' => 'M3 3h6v6H3z M15 15h6v6h-6z M6 9v9h9 M9 6h9v9',
        'calendar' => 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2',
        'organization' => 'M12 8V3H3v5h9 M7 8v5h10v4 M7 13v4 M3 17h8v5H3z M13 17h8v5h-8z',
        'send' => 'm22 2-7 20-4-9-9-4 20-7 M22 2 11 13',
        'home' => 'm3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-8H9v8H4a1 1 0 0 1-1-1z',
        'files' => 'M15 2H6a2 2 0 0 0-2 2v12 M15 2v6h6 M15 2l6 6v12a2 2 0 0 1-2 2H10a2 2 0 0 1-2-2V8h7',
        'sliders' => 'M4 21v-7 M4 10V3 M12 21v-9 M12 8V3 M20 21v-5 M20 12V3 M1 14h6 M9 8h6 M17 16h6',
        'briefcase' => 'M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2 M3 6h18v14H3z M3 11a20 20 0 0 0 18 0 M12 11v2',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'globe' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0 M2 12h20 M12 2a19 19 0 0 1 0 20 19 19 0 0 1 0-20',
        'archive' => 'M3 3h18v4H3z M5 7v14h14V7 M10 11h4',
        'chevron' => 'm9 5 7 7-7 7',
        'external' => 'M15 3h6v6 M10 14 21 3 M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5',
        'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9 M10 21h4',
        'mail' => 'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2 M22 6l-10 7L2 6',
        'user' => 'M20 21v-2a7 7 0 0 0-14 0v2 M17 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'grid' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'pen' => 'm16 3 5 5-12 12-6 1 1-6z M14 5l5 5',
        'comment' => 'M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5',
        'erase' => 'm18 3 3 3a2 2 0 0 1 0 3L10 20H5l-3-3a2 2 0 0 1 0-3L15 3a2 2 0 0 1 3 0 M7 10l7 7 M10 20h12',
    ];
@endphp
<svg {{ $attributes->class(['sidebar-icon']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="{{ $paths[$name] }}"/></svg>
