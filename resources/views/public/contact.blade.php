@extends('public.layout')
@section('title', 'Kontak')
@section('content')
<x-public-page-banner :site="$site" title="Kontak LPKA UMTAS" eyebrow="Informasi kelembagaan" :description="$site?->institution_name ?? 'Lembaga Pengembangan Kemahasiswaan dan Alumni'" />
<div class="public-container public-page-shell">
    <p class="public-meta">Universitas Muhammadiyah Tasikmalaya</p>
    <dl class="public-details public-contact">
        @if($site?->address)<div><dt>Alamat</dt><dd>{{ $site->address }}</dd></div>@endif
        @if($site?->email)<div><dt>Email</dt><dd><a href="mailto:{{ $site->email }}">{{ $site->email }}</a></dd></div>@endif
        @if($site?->phone)<div><dt>Telepon</dt><dd>{{ $site->phone }}</dd></div>@endif
        @if($site?->office_hours)<div><dt>Jam layanan</dt><dd>{{ $site->office_hours }}</dd></div>@endif
    </dl>
    @if(!$site?->email && !$site?->phone && !$site?->address)<x-public-empty>Informasi kontak resmi sedang dilengkapi.</x-public-empty>@endif
    <div class="public-form-actions flex flex-wrap gap-3"><a href="{{ route('public.services') }}" class="public-button public-button-primary">Layanan LPKA</a><a href="{{ route('public.guide') }}" class="public-button">Panduan pengajuan</a></div>
</div>
@endsection
