@extends('public.layout')
@section('title', $questionnaire->title)
@section('description', \Illuminate\Support\Str::limit($questionnaire->description ?? 'Kuesioner LPKA UMTAS.', 160))
@section('content')
<div class="public-container py-12">
    <div class="max-w-3xl">
        <a class="public-text-link" href="{{ route('public.questionnaires') }}">Daftar kuesioner</a>
        <h1 class="public-page-title">{{ $questionnaire->title }}</h1>
        @if($questionnaire->description)<p class="mt-5 whitespace-pre-line leading-relaxed text-zinc-600">{{ $questionnaire->description }}</p>@endif
        <p class="mt-5 text-sm text-zinc-600">Pertanyaan bertanda wajib harus dijawab. Jawaban hanya tersedia bagi pengelola kuesioner.</p>
        @if($errors->any())
            <div role="alert" class="mt-6 border-l-2 border-red-600 pl-4 text-sm text-red-700"><p class="font-medium">Periksa jawaban berikut.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('public.questionnaire-submit', $questionnaire->slug) }}" class="mt-8 space-y-8">
            @csrf
            @if($questionnaire->access_type === 'PUBLIC')
                <fieldset class="grid gap-4 border-b border-zinc-200 pb-6 sm:grid-cols-2">
                    <legend class="mb-4 text-lg font-medium">Identitas opsional</legend>
                    <div><label for="respondent-name" class="mb-2 block text-sm">Nama (opsional)</label><input id="respondent-name" name="respondent_name" value="{{ old('respondent_name') }}" maxlength="255" autocomplete="name" aria-describedby="respondent-name-error" class="w-full rounded-md border border-zinc-300 px-3 py-2"><p id="respondent-name-error" class="mt-2 text-sm text-red-700">@error('respondent_name'){{ $message }}@enderror</p></div>
                    <div><label for="respondent-email" class="mb-2 block text-sm">Email (opsional)</label><input id="respondent-email" name="respondent_email" type="email" value="{{ old('respondent_email') }}" maxlength="255" autocomplete="email" aria-describedby="respondent-email-error" class="w-full rounded-md border border-zinc-300 px-3 py-2"><p id="respondent-email-error" class="mt-2 text-sm text-red-700">@error('respondent_email'){{ $message }}@enderror</p></div>
                </fieldset>
            @endif
            @foreach($questionnaire->questions as $question)
                @php
                    $key = 'answers.'.$question->id;
                    $fieldId = 'answer-'.$question->id;
                    $errorId = $fieldId.'-error';
                    $fieldErrors = array_merge($errors->get($key), ...array_values($errors->get($key.'.*')));
                    $value = old($key);
                    $scalar = is_scalar($value) ? (string) $value : '';
                    $selectedValues = is_array($value) ? array_map('strval', array_filter($value, is_scalar(...))) : [];
                @endphp
                <section class="border-b border-zinc-200 pb-7">
                    @if(in_array($question->question_type, ['radio', 'checkbox'], true))
                        <fieldset aria-describedby="{{ $errorId }}">
                            <legend class="mb-4 font-medium">{{ $loop->iteration }}. {{ $question->question_text }} <span class="text-xs font-normal text-zinc-600">({{ $question->is_required ? 'wajib' : 'opsional' }})</span></legend>
                            <div class="space-y-3">
                                @foreach($question->options as $option)
                                    <label class="flex items-start gap-3" for="{{ $fieldId }}-{{ $option->id }}">
                                        <input id="{{ $fieldId }}-{{ $option->id }}" type="{{ $question->question_type }}" name="answers[{{ $question->id }}]{{ $question->question_type === 'checkbox' ? '[]' : '' }}" value="{{ $option->id }}" @checked($question->question_type === 'checkbox' ? in_array((string) $option->id, $selectedValues, true) : ($scalar === (string) $option->id)) @required($question->question_type === 'radio' && $question->is_required) aria-describedby="{{ $errorId }}" @if($fieldErrors) aria-invalid="true" @endif class="mt-1 size-4 accent-zinc-900">
                                        <span>{{ $option->option_text }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @else
                        <label for="{{ $fieldId }}" class="mb-3 block font-medium">{{ $loop->iteration }}. {{ $question->question_text }} <span class="text-xs font-normal text-zinc-600">({{ $question->is_required ? 'wajib' : 'opsional' }})</span></label>
                        @if($question->question_type === 'textarea')
                            <textarea id="{{ $fieldId }}" name="answers[{{ $question->id }}]" rows="5" maxlength="10000" @required($question->is_required) aria-describedby="{{ $errorId }}" @if($fieldErrors) aria-invalid="true" @endif class="w-full rounded-md border border-zinc-300 px-3 py-2">{{ $scalar }}</textarea>
                        @elseif(in_array($question->question_type, ['select', 'rating'], true))
                            <select id="{{ $fieldId }}" name="answers[{{ $question->id }}]" @required($question->is_required) aria-describedby="{{ $errorId }}" @if($fieldErrors) aria-invalid="true" @endif class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2">
                                <option value="">Pilih jawaban</option>
                                @if($question->question_type === 'rating')
                                    @foreach(range($question->rating_min, $question->rating_max) as $rating)<option value="{{ $rating }}" @selected($scalar === (string) $rating)>{{ $rating }}</option>@endforeach
                                @else
                                    @foreach($question->options as $option)<option value="{{ $option->id }}" @selected($scalar === (string) $option->id)>{{ $option->option_text }}</option>@endforeach
                                @endif
                            </select>
                        @else
                            <input id="{{ $fieldId }}" name="answers[{{ $question->id }}]" value="{{ $scalar }}" maxlength="1000" @required($question->is_required) aria-describedby="{{ $errorId }}" @if($fieldErrors) aria-invalid="true" @endif class="w-full rounded-md border border-zinc-300 px-3 py-2">
                        @endif
                    @endif
                    <div id="{{ $errorId }}" class="mt-2 text-sm text-red-700">@foreach($fieldErrors as $message)<p>{{ $message }}</p>@endforeach</div>
                </section>
            @endforeach
            <button class="public-button public-button-primary" type="submit">Kirim jawaban</button>
        </form>
    </div>
</div>
@endsection
