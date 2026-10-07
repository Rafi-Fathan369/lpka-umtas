<x-layouts::app title="Kuesioner">
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4"><h1 class="text-2xl font-semibold">Kuesioner</h1><flux:button :href="route('questionnaires.create')" variant="primary">Buat kuesioner</flux:button></div>
    @include('service-master.feedback')
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><caption class="sr-only">Daftar kuesioner dan ketersediaannya</caption><thead class="border-b border-zinc-300"><tr><th class="py-3 pr-4">Judul</th><th class="pr-4">Akses</th><th class="pr-4">Aktif</th><th class="pr-4">Pertanyaan</th><th class="pr-4">Respons</th><th>Tindakan</th></tr></thead><tbody>
        @forelse($questionnaires as $questionnaire)
            <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-4 pr-4 font-medium">{{ $questionnaire->title }}</td><td class="pr-4">{{ $questionnaire->access_type === 'PUBLIC' ? 'Publik' : 'Akun' }}</td><td class="pr-4">{{ $questionnaire->is_active ? 'Ya' : 'Tidak' }}</td><td class="pr-4">{{ $questionnaire->questions_count }}</td><td class="pr-4">{{ $questionnaire->responses_count }}</td><td class="whitespace-nowrap"><a class="mr-4 underline" href="{{ route('questionnaires.edit', $questionnaire) }}">Edit & pertanyaan</a><a class="underline" href="{{ route('questionnaires.results', $questionnaire) }}">Hasil</a></td></tr>
        @empty
            <tr><td colspan="6" class="py-6 text-zinc-500">Belum ada kuesioner.</td></tr>
        @endforelse
    </tbody></table></div>{{ $questionnaires->links() }}
</div>
</x-layouts::app>
