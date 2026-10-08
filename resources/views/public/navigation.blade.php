<ul class="{{ $mobile ? 'space-y-3' : 'flex flex-wrap items-center gap-x-7 gap-y-2 py-3' }} text-sm">
    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a></li>
    <li><details class="public-dropdown"><summary>Profil</summary><ul class="{{ $mobile ? 'mt-2 space-y-2 border-l border-zinc-200 pl-4' : 'public-dropdown-list' }}">@foreach(['tentang-lpka' => 'Tentang LPKA', 'visi-misi' => 'Visi & Misi', 'struktur-organisasi' => 'Struktur Organisasi', 'tugas-fungsi' => 'Tugas & Fungsi'] as $slug => $label)<li><a href="{{ route('public.profile', $slug) }}">{{ $label }}</a></li>@endforeach</ul></details></li>
    <li><details class="public-dropdown"><summary>ORMAWA</summary><ul class="{{ $mobile ? 'mt-2 space-y-2 border-l border-zinc-200 pl-4' : 'public-dropdown-list' }}"><li><a href="{{ route('public.ormawas') }}">Semua ORMAWA</a></li>@foreach(\App\Enums\OrmawaCategory::cases() as $category)<li><a href="{{ route('public.ormawas', ['kategori' => $category->value]) }}">{{ $category->label() }}</a></li>@endforeach</ul></details></li>
    <li><details class="public-dropdown"><summary>Bagian</summary><ul class="{{ $mobile ? 'mt-2 space-y-2 border-l border-zinc-200 pl-4' : 'public-dropdown-list' }}">@forelse($publicDivisions as $division)<li><a href="{{ route('public.division', $division->slug) }}">{{ $division->name }}</a></li>@empty<li class="text-zinc-500">Informasi bagian sedang dilengkapi.</li>@endforelse</ul></details></li>
    <li><details class="public-dropdown"><summary>Layanan</summary><ul class="{{ $mobile ? 'mt-2 space-y-2 border-l border-zinc-200 pl-4' : 'public-dropdown-list' }}"><li><a href="{{ route('public.services') }}">Ajukan Layanan</a></li><li><a href="{{ route('public.letter-create') }}">Kirim Surat</a></li><li><a href="{{ route('public.letter-tracking') }}">Cek Status Surat</a></li><li><a href="{{ route('guest-submissions.tracking') }}">Cek Status</a></li><li><a href="{{ route('public.guide') }}">Panduan</a></li><li><a href="{{ route('public.faq') }}">FAQ</a></li></ul></details></li>
    <li><a href="{{ route('public.agendas') }}" @if(request()->routeIs('public.agendas', 'public.agenda')) aria-current="page" @endif>Agenda</a></li>
    <li><a href="{{ route('public.news') }}">Berita</a></li>
    <li><a href="{{ route('public.questionnaires') }}">Kuesioner</a></li>
    <li><a href="{{ route('public.portal') }}">Portal</a></li>
    <li><a href="{{ route('public.downloads') }}">Unduhan</a></li>
    <li><a href="{{ route('public.contact') }}">Kontak</a></li>
    <li><a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="font-semibold">{{ auth()->check() ? 'Dashboard' : 'Login' }}</a></li>
</ul>
