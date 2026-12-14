{{-- Alternate authenticated entry point shares the same authorized shell. --}}
<x-layouts::app.sidebar :title="$title ?? null">
    {{ $slot }}
</x-layouts::app.sidebar>
