@extends('public.layout')
@section('title', 'ORMAWA')
@section('content')
<div class="public-container py-12">
    <p class="public-eyebrow">Organisasi kemahasiswaan</p>
    <h1 class="public-page-title">ORMAWA UMTAS</h1>
    <nav aria-label="Kategori ORMAWA" class="my-8 flex flex-wrap gap-x-6 gap-y-3 border-b border-zinc-200 pb-5 text-sm">
        <a href="{{ route('public.ormawas') }}" @if($selectedCategory === null) aria-current="page" class="font-semibold underline underline-offset-4" @endif>Semua ORMAWA</a>
        @foreach(\App\Enums\OrmawaCategory::cases() as $category)
            <a href="{{ route('public.ormawas', ['kategori' => $category->value]) }}" @if($selectedCategory === $category->value) aria-current="page" class="font-semibold underline underline-offset-4" @endif>{{ $category->label() }}</a>
        @endforeach
    </nav>
    @include('public.ormawa-list', ['headingLevel' => 2])
    {{ $ormawas->links() }}
</div>
@endsection
