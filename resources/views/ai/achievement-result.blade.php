<x-layouts::app title="Asisten Analisis Prestasi">
    <div class="dashboard-page mx-auto max-w-4xl space-y-5"><header><x-dashboard-heading>Asisten Analisis Prestasi</x-dashboard-heading><p class="mt-2 text-sm text-zinc-600">Jelaskan capaian dan tren dari statistik prestasi yang dapat Anda akses.</p></header>
        @include('ai.workspace', ['analysis' => true, 'answerRoute' => route('ai.achievements.answer')])
    </div>
</x-layouts::app>
