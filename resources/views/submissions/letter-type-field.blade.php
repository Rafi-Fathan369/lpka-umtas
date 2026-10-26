@if($requiresLetterType)
    <flux:select name="letter_type" label="Jenis surat (wajib sebelum dikirim)">
        <option value="">Pilih jenis surat</option>
        @foreach(\App\Enums\SubmissionLetterType::cases() as $letterType)
            <option value="{{ $letterType->value }}" @selected(old('letter_type', $selectedLetterType ?? null) === $letterType->value)>{{ $letterType->label() }}</option>
        @endforeach
    </flux:select>
@endif
