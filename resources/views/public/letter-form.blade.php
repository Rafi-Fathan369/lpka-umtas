@extends('public.layout')
@section('title', 'Kirim Surat ke LPKA')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Kirim Surat ke LPKA" eyebrow="Persuratan" description="Unggah satu PDF surat resmi beserta seluruh isi pendukungnya. Maksimal 20 MB, atau batas layanan yang lebih kecil. Pengiriman tidak memerlukan login." :back-url="route('public.services')" back-label="Layanan" />
    @include('service-master.feedback')
    @if(!$available)<p class="mt-8 border-t border-zinc-200 py-6">Layanan Kirim Surat belum tersedia. Hubungi LPKA melalui <a class="underline" href="{{ route('public.contact') }}">Kontak</a>.</p>
    @else
    <form action="{{ route('public.letter-store') }}" method="POST" enctype="multipart/form-data" class="public-form mt-8 grid gap-5 sm:grid-cols-2">
        @csrf
        @foreach(['sender_name' => ['Nama Pengirim', true, 'text', 255], 'nim' => ['NIM (opsional)', false, 'text', 50]] as $name => $field)
        <div><label for="letter-{{ $name }}" class="mb-2 block text-sm">{{ $field[0] }}@if($field[1]) (wajib)@endif</label><input id="letter-{{ $name }}" name="{{ $name }}" type="{{ $field[2] }}" @required($field[1]) maxlength="{{ $field[3] }}" value="{{ old($name) }}" class="w-full rounded-md border border-zinc-300 px-3 py-2"></div>
        @endforeach
        <div><label for="letter-origin" class="mb-2 block text-sm">Asal Pengirim (wajib)</label><select id="letter-origin" name="sender_origin" required class="w-full rounded-md border border-zinc-300 px-3 py-2"><option value="">Pilih asal</option>@foreach(\App\Enums\LetterSenderOrigin::cases() as $origin)<option value="{{ $origin->value }}" @selected(old('sender_origin') === $origin->value)>{{ $origin->label() }}</option>@endforeach</select></div>
        <div><label for="letter-ormawa" class="mb-2 block text-sm">ORMAWA terdaftar (opsional, untuk asal ORMAWA)</label><select id="letter-ormawa" name="ormawa_id" class="w-full rounded-md border border-zinc-300 px-3 py-2"><option value="">Isi nama organisasi sendiri</option>@foreach($ormawas as $ormawa)<option value="{{ $ormawa->id }}" @selected((string)old('ormawa_id') === (string)$ormawa->id)>{{ $ormawa->name }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label for="letter-organization" class="mb-2 block text-sm">Nama ORMAWA / Fakultas / Unit / Instansi</label><input id="letter-organization" name="organization_name" maxlength="255" value="{{ old('organization_name') }}" class="w-full rounded-md border border-zinc-300 px-3 py-2"><p class="mt-2 text-xs text-zinc-600">Wajib diisi kecuali memilih ORMAWA terdaftar. Pemilihan ORMAWA tidak membuktikan keanggotaan atau kewenangan mewakili organisasi.</p></div>
        @foreach(['email' => ['Email', 'email', 255], 'phone' => ['Nomor HP', 'tel', 30]] as $name => $field)
        <div><label for="letter-{{ $name }}" class="mb-2 block text-sm">{{ $field[0] }}</label><input id="letter-{{ $name }}" name="{{ $name }}" type="{{ $field[1] }}" maxlength="{{ $field[2] }}" value="{{ old($name) }}" class="w-full rounded-md border border-zinc-300 px-3 py-2"></div>
        @endforeach
        <p class="sm:col-span-2 text-xs text-zinc-600">Isi setidaknya satu kontak: email atau nomor HP yang valid.</p>
        <div class="sm:col-span-2"><label for="letter-subject" class="mb-2 block text-sm">Perihal Surat (wajib)</label><input id="letter-subject" name="subject" required maxlength="255" value="{{ old('subject') }}" class="w-full rounded-md border border-zinc-300 px-3 py-2"></div>
        <div class="sm:col-span-2"><label for="letter-file" class="mb-2 block text-sm">Upload Surat PDF (satu berkas, wajib)</label><input id="letter-file" data-max-file-bytes="{{ $maxFileBytes }}" aria-describedby="letter-file-error" type="file" name="file" accept=".pdf,application/pdf" required class="w-full text-sm"><p id="letter-file-error" role="alert" aria-live="polite" class="mt-2 text-sm text-red-700"></p><p class="mt-2 text-xs text-zinc-600">Setelah validasi server atau muat ulang, pilih kembali PDF. Peramban tidak dapat mengembalikan berkas secara otomatis.</p></div>
        <div class="sm:col-span-2"><label for="letter-note" class="mb-2 block text-sm">Keterangan (opsional)</label><textarea id="letter-note" name="note" rows="4" maxlength="10000" class="w-full rounded-md border border-zinc-300 px-3 py-2">{{ old('note') }}</textarea></div>
        <div class="public-form-actions sm:col-span-2"><button class="public-button public-button-primary" type="submit">Kirim Surat</button><a class="public-text-link ml-4" href="{{ route('public.letter-tracking') }}">Cek Status Surat</a></div>
    </form>
    @endif
</div>
@endsection
