@props(['name' => 'arrow'])
{{-- Heroicons outline paths, consistent with the application's Flux icon set. --}}
<svg {{ $attributes }} width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('academic')<path d="m2.25 9 9.75-5.25L21.75 9 12 14.25 2.25 9ZM6 11v5.5c3.5 2.5 8.5 2.5 12 0V11M21.75 9v7.5" />@break
        @case('people')<path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21v-2a8 8 0 0 1 16 0v2M19 4a3 3 0 0 1 0 6M22 20v-2a7 7 0 0 0-3-5" />@break
        @case('spark')<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Z" />@break
        @case('briefcase')<path d="M8 6V4h8v2M3 7h18v14H3V7Zm0 5a25 25 0 0 0 18 0M10 12v3h4v-3" />@break
        @case('heart')<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" />@break
        @case('check')<path d="m7 12 3 3 7-7M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />@break
        @case('person')<path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.1a7.5 7.5 0 0 1 15 0 17.9 17.9 0 0 1-15 0Z" />@break
        @case('organization')<path d="M18 18.7a9.1 9.1 0 0 0 3.7-.5 3 3 0 0 0-5.4-1.8M18 18.7v.1c0 .2 0 .5-.1.7a12 12 0 0 1-11.8 0V18.7m11.9 0a6 6 0 0 0-12 0m0 0a9.1 9.1 0 0 1-3.7-.5 3 3 0 0 1 5.4-1.8M15 6.8a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.3 2.3 0 1 1-4.5 0 2.3 2.3 0 0 1 4.5 0Zm-13.5 0a2.3 2.3 0 1 1-4.5 0 2.3 2.3 0 0 1 4.5 0Z" />@break
        @case('document')<path d="M15.8 2.3H6.7A2.2 2.2 0 0 0 4.5 4.5v15a2.2 2.2 0 0 0 2.2 2.2h10.6a2.2 2.2 0 0 0 2.2-2.2V6l-3.7-3.7ZM15 2.3V6h4.5M8.3 10.5h7.4m-7.4 3h7.4m-7.4 3h4.4" />@break
        @default<path d="M4.5 12h15m-6-6 6 6-6 6" />
    @endswitch
</svg>
