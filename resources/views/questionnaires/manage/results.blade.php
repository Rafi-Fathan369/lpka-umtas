<x-layouts::app title="Hasil kuesioner">
<div class="mx-auto max-w-6xl space-y-8">
    <div><a class="text-sm underline" href="{{ route('questionnaires.edit', $questionnaire) }}">Edit kuesioner</a><h1 class="mt-4 text-2xl font-semibold">Hasil: {{ $questionnaire->title }}</h1><p class="mt-4 text-sm">Total respons: <strong>{{ $total }}</strong></p></div>
    <section class="border-t border-zinc-300 pt-6"><h2 class="text-xl font-medium">Ringkasan jawaban</h2>
        @foreach($questionnaire->questions as $question)
            <div class="mt-6"><h3 class="font-medium">{{ $loop->iteration }}. {{ $question->question_text }}</h3>
                @if($question->hasChoices())
                    @php
                        $counts = ($choiceCounts->get($question->id) ?? collect())->keyBy('option_id');
                    @endphp
                    <table class="mt-3 w-full max-w-2xl text-left text-sm">
                        <thead class="border-b border-zinc-200"><tr><th class="py-2">Pilihan</th><th>Jumlah pilihan</th></tr></thead>
                        <tbody>
                            @foreach($question->options as $option)
                                <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-2">{{ $option->option_text }}</td><td>{{ $counts->get($option->id)?->getAttribute('total') ?? 0 }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @elseif($question->question_type === 'rating')
                    @php
                        $distribution = $ratings->get($question->id) ?? collect();
                        $count = $distribution->sum('total');
                        $sum = $distribution->sum(fn ($row) => (int) $row->answer_text * (int) $row->getAttribute('total'));
                        $ratingCounts = $distribution->keyBy('answer_text');
                    @endphp
                    <p class="mt-3 text-sm">Rata-rata: {{ $count ? number_format($sum / $count, 2, ',', '.') : 'Belum ada jawaban' }} · Jawaban: {{ $count }}</p>
                    <table class="mt-3 w-full max-w-2xl text-left text-sm"><thead class="border-b border-zinc-200"><tr><th class="py-2">Nilai</th><th>Jumlah</th></tr></thead><tbody>@foreach(range($question->rating_min, $question->rating_max) as $rating)<tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-2">{{ $rating }}</td><td>{{ $ratingCounts->get($rating)?->getAttribute('total') ?? 0 }}</td></tr>@endforeach</tbody></table>
                @else
                    <p class="mt-2 text-sm text-zinc-500">Jawaban teks ditampilkan pada daftar respons berikut.</p>
                @endif
            </div>
        @endforeach
    </section>
    <section class="border-t border-zinc-300 pt-6"><h2 class="text-xl font-medium">Respons terkirim</h2><p class="mt-2 text-sm text-zinc-500">Identitas dan jawaban hanya untuk pengelola. Pilihan jamak dihitung per pilihan, sehingga jumlah pilihan dapat melebihi jumlah respons.</p>
        @forelse($responses as $response)
            <article class="mt-6 border-t border-zinc-200 pt-5 dark:border-zinc-700"><h3 class="font-medium">{{ $response->submitted_at->format('d/m/Y H:i:s') }}</h3><p class="mt-2 text-sm">{{ $response->user?->name ?? $response->respondent_name ?? 'Responden tanpa nama' }}@if($response->respondent_email) · {{ $response->respondent_email }}@endif</p><dl class="mt-4 space-y-3">@foreach($response->answers->groupBy('question_id') as $answers)<div><dt class="text-sm font-medium">{{ $answers->first()->question->question_text }}</dt><dd class="mt-1 whitespace-pre-line text-sm text-zinc-500">{{ $answers->map(fn ($answer) => $answer->option?->option_text ?? $answer->answer_text)->implode('; ') }}</dd></div>@endforeach</dl></article>
        @empty
            <p class="mt-5 text-sm text-zinc-500">Belum ada respons.</p>
        @endforelse
        <div class="mt-6">{{ $responses->links() }}</div>
    </section>
</div>
@include('ai.questionnaire-form')
</x-layouts::app>
