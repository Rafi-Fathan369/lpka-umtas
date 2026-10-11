<x-layouts::app title="Bantuan AI"><div class="dashboard-page mx-auto max-w-4xl space-y-6"><div><x-dashboard-heading class="text-2xl font-semibold">Bantuan AI</x-dashboard-heading><p class="mt-3 text-sm text-zinc-500">Informasi dan rekomendasi memakai sumber publik yang disetujui. Ringkasan dokumen tersedia pada detail pengajuan yang dapat Anda akses. AI tidak membuat keputusan atau mengubah data layanan.</p></div>
@include('ai.prompt', ['answerRoute' => route('ai.answer')])
@can('viewSystemReports')<p class="text-sm"><a href="{{ route('reports.index') }}" class="underline">Atur filter laporan</a> untuk meminta penjelasan agregat yang diizinkan.</p>@endcan
@can('viewAny', \App\Models\Questionnaire::class)<p class="text-sm">Ringkasan kuesioner tersedia pada halaman hasil masing-masing kuesioner.</p>@endcan
@include('ai.result')
</div></x-layouts::app>
