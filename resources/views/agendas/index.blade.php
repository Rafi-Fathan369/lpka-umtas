<x-layouts::app title="Agenda & Kalender">
<div class="mx-auto max-w-6xl space-y-7">
    <div class="flex flex-wrap items-center justify-between gap-4"><h1 class="text-2xl font-semibold">Agenda & Kalender</h1>@can('create', \App\Models\Agenda::class)<flux:button :href="route('agendas.create')" variant="primary">Buat Agenda</flux:button>@endcan</div>
    @include('service-master.feedback')
    @include('agendas.filters', ['internal' => true])
    @include('agendas.calendar', ['internal' => true])
    @include('agendas.list', ['internal' => true])
</div>
</x-layouts::app>
