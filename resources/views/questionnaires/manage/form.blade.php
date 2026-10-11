<x-layouts::app :title="$questionnaire->exists ? 'Edit kuesioner' : 'Buat kuesioner'">
<div class="dashboard-page mx-auto max-w-4xl space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4"><x-dashboard-heading class="text-2xl font-semibold">{{ $questionnaire->exists ? 'Edit kuesioner' : 'Buat kuesioner' }}</x-dashboard-heading><a class="text-sm underline" href="{{ route('questionnaires.index') }}">Daftar kuesioner</a></div>
    @include('service-master.feedback')
    <form method="POST" action="{{ $questionnaire->exists ? route('questionnaires.update', $questionnaire) : route('questionnaires.store') }}" class="grid gap-5 sm:grid-cols-2">
        @csrf
        @if($questionnaire->exists) @method('PUT') @endif
        <div><label for="questionnaire-title" class="mb-2 block text-sm">Judul</label><input id="questionnaire-title" name="title" required maxlength="255" value="{{ old('title', $questionnaire->title) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="questionnaire-slug" class="mb-2 block text-sm">Slug</label><input id="questionnaire-slug" name="slug" required maxlength="255" value="{{ old('slug', $questionnaire->slug) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div class="sm:col-span-2"><label for="questionnaire-description" class="mb-2 block text-sm">Deskripsi</label><textarea id="questionnaire-description" name="description" rows="4" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2">{{ old('description', $questionnaire->description) }}</textarea></div>
        <div><label for="questionnaire-access" class="mb-2 block text-sm">Akses</label><select id="questionnaire-access" name="access_type" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="PUBLIC" @selected(old('access_type', $questionnaire->access_type) === 'PUBLIC')>Publik</option><option value="AUTHENTICATED" @selected(old('access_type', $questionnaire->access_type) === 'AUTHENTICATED')>Memerlukan login</option></select></div>
        <div><label for="questionnaire-active" class="mb-2 block text-sm">Aktif</label><select id="questionnaire-active" name="is_active" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="0" @selected(!old('is_active', $questionnaire->is_active))>Tidak</option>@if($questionnaire->exists)<option value="1" @selected(old('is_active', $questionnaire->is_active))>Ya</option>@endif</select></div>
        <div><label for="questionnaire-start" class="mb-2 block text-sm">Mulai (opsional)</label><input id="questionnaire-start" type="datetime-local" name="starts_at" value="{{ old('starts_at', $questionnaire->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="questionnaire-end" class="mb-2 block text-sm">Selesai (opsional)</label><input id="questionnaire-end" type="datetime-local" name="ends_at" value="{{ old('ends_at', $questionnaire->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <p class="text-xs text-zinc-500 sm:col-span-2">Waktu mengikuti zona aplikasi: {{ config('app.timezone') }}. Simpan kuesioner nonaktif, susun pertanyaan, lalu aktifkan.</p>
        <div class="sm:col-span-2"><flux:button type="submit" variant="primary">Simpan kuesioner</flux:button></div>
    </form>
    @if($questionnaire->exists)
        @php($builderEditable = !$questionnaire->is_active && $questionnaire->responses_count === 0)
        <section class="border-t border-zinc-300 pt-8">
            <h2 class="text-xl font-medium">Susunan pertanyaan</h2>
            <p class="mt-3 text-sm text-zinc-500">Pertanyaan hanya dapat diubah ketika nonaktif dan belum ada respons. Setelah respons pertama, definisi dipertahankan agar hasil tetap bermakna. Mengubah tipe menjadi teks atau skala menghapus pilihan lama.</p>
            @foreach($questionnaire->questions as $question)
                <article class="mt-7 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                    <h3 class="mb-4 font-medium">{{ $loop->iteration }}. {{ $question->question_text }}</h3>
                    @if($builderEditable)
                        @include('questionnaires.manage.reorder', ['ids' => $questionnaire->questions->modelKeys(), 'index' => $loop->index, 'action' => route('questionnaires.questions.reorder', $questionnaire), 'label' => $question->question_text])
                        <form method="POST" action="{{ route('questionnaires.questions.update', [$questionnaire, $question]) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                            @csrf @method('PUT')
                            @include('questionnaires.manage.question-fields', ['prefix' => 'question-'.$question->id])
                            <div class="sm:col-span-2"><flux:button type="submit">Simpan pertanyaan</flux:button></div>
                        </form>
                        <form method="POST" action="{{ route('questionnaires.questions.destroy', [$questionnaire, $question]) }}" class="mt-3" data-confirm-message="Hapus data ini? Periksa kembali sebelum melanjutkan." data-confirm-danger onsubmit="return confirm('Hapus data ini? Periksa kembali sebelum melanjutkan.')">@csrf @method('DELETE')<button class="text-sm text-red-600 underline" type="submit">Hapus pertanyaan</button></form>
                    @else
                        <p class="text-sm text-zinc-500">Tipe: {{ $question->question_type }} · {{ $question->is_required ? 'Wajib' : 'Opsional' }}@if($question->question_type === 'rating') · Rentang {{ $question->rating_min }}–{{ $question->rating_max }}@endif</p>
                    @endif
                    @if($question->hasChoices())
                        <h4 class="mt-5 text-sm font-medium">Pilihan jawaban</h4>
                        <div class="mt-3 space-y-4">
                            @foreach($question->options as $option)
                                <div class="border-l border-zinc-300 pl-4">
                                    @if($builderEditable)
                                        <form method="POST" action="{{ route('questionnaires.options.update', [$questionnaire, $question, $option]) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')<label class="sr-only" for="option-{{ $option->id }}">Pilihan {{ $loop->iteration }}</label><input id="option-{{ $option->id }}" name="option_text" value="{{ $option->option_text }}" required maxlength="255" class="min-w-0 flex-1 rounded-md border border-zinc-300 bg-transparent px-3 py-2 text-sm"><button class="rounded-md border border-zinc-300 px-3 py-2 text-sm" type="submit">Simpan</button></form>
                                        <div class="mt-2 flex flex-wrap gap-4">
                                            @include('questionnaires.manage.reorder', ['ids' => $question->options->modelKeys(), 'index' => $loop->index, 'action' => route('questionnaires.options.reorder', [$questionnaire, $question]), 'label' => $option->option_text])
                                            <form method="POST" action="{{ route('questionnaires.options.destroy', [$questionnaire, $question, $option]) }}" data-confirm-message="Hapus data ini? Periksa kembali sebelum melanjutkan." data-confirm-danger onsubmit="return confirm('Hapus data ini? Periksa kembali sebelum melanjutkan.')">@csrf @method('DELETE')<button class="text-xs text-red-600 underline" type="submit">Hapus pilihan</button></form>
                                        </div>
                                    @else
                                        <p class="text-sm">{{ $option->option_text }}</p>
                                    @endif
                                </div>
                            @endforeach
                            @if($builderEditable)
                                <form method="POST" action="{{ route('questionnaires.options.store', [$questionnaire, $question]) }}" class="flex flex-wrap gap-2">@csrf<label class="sr-only" for="new-option-{{ $question->id }}">Pilihan baru</label><input id="new-option-{{ $question->id }}" name="option_text" required maxlength="255" placeholder="Pilihan baru" class="min-w-0 flex-1 rounded-md border border-zinc-300 bg-transparent px-3 py-2 text-sm"><button type="submit" class="rounded-md border border-zinc-300 px-3 py-2 text-sm">Tambah pilihan</button></form>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
            @if($builderEditable)
                <section class="mt-8 border-t border-zinc-300 pt-6"><h3 class="mb-4 font-medium">Tambah pertanyaan</h3><form method="POST" action="{{ route('questionnaires.questions.store', $questionnaire) }}" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    @include('questionnaires.manage.question-fields', ['question' => new \App\Models\Question(['question_type' => 'text']), 'prefix' => 'new-question'])
                    <div class="sm:col-span-2"><flux:button type="submit">Tambah pertanyaan</flux:button></div>
                </form></section>
            @endif
        </section>
        <a class="inline-block text-sm underline" href="{{ route('questionnaires.results', $questionnaire) }}">Lihat hasil dan respons</a>
    @endif
</div>
</x-layouts::app>
