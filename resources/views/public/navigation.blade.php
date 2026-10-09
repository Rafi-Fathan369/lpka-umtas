<ul class="public-nav-list {{ $mobile ? 'public-nav-list-mobile' : 'public-nav-list-desktop' }}">
    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a></li>
    <li>
        <details class="public-dropdown" @if(request()->routeIs('public.profile')) data-active @endif>
            <summary>Profil</summary>
            <ul class="public-dropdown-list">
                @foreach(['tentang-lpka' => 'Tentang LPKA', 'visi-misi' => 'Visi & Misi', 'struktur-organisasi' => 'Struktur Organisasi', 'tugas-fungsi' => 'Tugas & Fungsi'] as $slug => $label)
                    <li><a href="{{ route('public.profile', $slug) }}" @if(request()->routeIs('public.profile') && request()->route('slug') === $slug) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </details>
    </li>
    <li>
        <details class="public-dropdown" @if(request()->routeIs('public.division')) data-active @endif>
            <summary>Bagian</summary>
            <ul class="public-dropdown-list">
                @forelse($publicDivisions as $division)
                    <li><a href="{{ route('public.division', $division->slug) }}" @if(request()->routeIs('public.division') && request()->route('slug') === $division->slug) aria-current="page" @endif>{{ $division->name }}</a></li>
                @empty
                    <li class="public-nav-empty">Informasi bagian sedang dilengkapi.</li>
                @endforelse
            </ul>
        </details>
    </li>
    <li>
        <details class="public-dropdown" @if(request()->routeIs('public.services', 'public.service', 'public.guide', 'public.faq', 'guest-submissions.*', 'public.letters.*')) data-active @endif>
            <summary>Layanan</summary>
            <ul class="public-dropdown-list">
                @foreach(['public.services' => 'Ajukan Layanan', 'guest-submissions.tracking' => 'Cek Status', 'public.guide' => 'Panduan', 'public.faq' => 'FAQ'] as $destination => $label)
                    <li><a href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </details>
    </li>
    <li>
        <details class="public-dropdown" @if(request()->routeIs('public.ormawas', 'public.ormawa')) data-active @endif>
            <summary>ORMAWA</summary>
            <ul class="public-dropdown-list">
                <li><a href="{{ route('public.ormawas') }}">Semua ORMAWA</a></li>
                @foreach(\App\Enums\OrmawaCategory::cases() as $category)
                    <li><a href="{{ route('public.ormawas', ['kategori' => $category->value]) }}">{{ $category->label() }}</a></li>
                @endforeach
            </ul>
        </details>
    </li>
    <li><a href="{{ route('public.agendas') }}" @if(request()->routeIs('public.agendas', 'public.agenda')) aria-current="page" @endif>Agenda</a></li>
    <li><a href="{{ route('public.news') }}" @if(request()->routeIs('public.news', 'public.article')) aria-current="page" @endif>Berita</a></li>
    <li>
        <details class="public-dropdown public-dropdown-right" @if(request()->routeIs('public.questionnaires', 'public.questionnaire*', 'public.portal', 'public.downloads', 'public.contact')) data-active @endif>
            <summary>Informasi</summary>
            <ul class="public-dropdown-list">
                @foreach(['public.questionnaires' => 'Kuesioner', 'public.portal' => 'Portal', 'public.downloads' => 'Unduhan', 'public.contact' => 'Kontak'] as $destination => $label)
                    <li><a href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </details>
    </li>
    <li class="public-account-item"><a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="public-account-link">{{ auth()->check() ? 'Dashboard' : 'Login' }}</a></li>
</ul>
