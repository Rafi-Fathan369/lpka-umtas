<x-layouts::app title="Agenda & Kalender">
<div class="dashboard-page mx-auto max-w-6xl space-y-7">
    <div class="flex flex-wrap items-center justify-between gap-4"><x-dashboard-heading class="text-2xl font-semibold">Agenda & Kalender</x-dashboard-heading>@can('create', \App\Models\Agenda::class)<flux:button :href="route('agendas.create')" variant="primary">Buat Agenda</flux:button>@endcan</div>
    @include('service-master.feedback')
    @include('agendas.filters', ['internal' => true])
    <div class="dashboard-calendar" role="region" aria-label="Kalender agenda — gulir horizontal" tabindex="0">@include('agendas.calendar', ['internal' => true])</div>
    @include('agendas.list', ['internal' => true])
</div>
</x-layouts::app>
