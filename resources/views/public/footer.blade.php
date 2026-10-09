<footer class="public-footer">
    <div class="public-container public-footer-grid">
        <div>
            <x-public-brand footer />
            @unless(is_file(public_path('images/branding/lpka-logo.png')))<p class="public-footer-tagline">Achieving a Brighter Future</p>@endunless
        </div>
        <nav aria-label="Informasi pendukung">
            <h2>Menu Cepat</h2>
            <ul class="public-footer-links">
                @foreach(['public.profile' => 'Profil', 'public.ormawas' => 'ORMAWA', 'public.services' => 'Layanan', 'guest-submissions.tracking' => 'Cek Status', 'public.news' => 'Berita', 'public.agendas' => 'Agenda', 'public.guide' => 'Panduan', 'public.faq' => 'FAQ', 'public.downloads' => 'Unduhan'] as $destination => $label)
                    <li><a href="{{ $destination === 'public.profile' ? route($destination, 'tentang-lpka') : route($destination) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
            <details class="public-footer-portals">
                <summary>Portal UMTAS</summary>
                <ul>
                    @forelse($publicLinks as $link)
                        <li><a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer external">{{ $link->name }}<span class="sr-only"> (buka di tab baru)</span></a></li>
                    @empty
                        <li><a href="{{ route('public.portal') }}">Lihat portal</a></li>
                    @endforelse
                </ul>
            </details>
        </nav>
        <div>
            <h2>Kontak</h2>
            <address>
                @if(filled($site?->address))<p>{{ $site->address }}</p>@endif
                @if(filled($site?->email))<p>{{ $site->email }}</p>@endif
                @if(filled($site?->phone))<p>{{ $site->phone }}</p>@endif
                @if(filled($site?->office_hours))<p>{{ $site->office_hours }}</p>@endif
            </address>
            <a href="{{ route('public.contact') }}" class="public-footer-contact">Informasi kontak <span aria-hidden="true">→</span></a>
        </div>
        <div>
            <h2>Ikuti Kami</h2>
            @if($publicSocialLinks->isNotEmpty())
                <ul class="public-footer-socials">
                    @foreach($publicSocialLinks as $link)
                        <li><a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer external">{{ $link->name }} <span aria-hidden="true">↗</span><span class="sr-only"> (buka di tab baru)</span></a></li>
                    @endforeach
                </ul>
            @else
                <p class="public-footer-note">Tautan resmi tersedia melalui <a href="{{ route('public.portal') }}">Portal</a>.</p>
            @endif
        </div>
    </div>
    <div class="public-footer-bottom"><div class="public-container"><p>© {{ now()->year }} LPKA UMTAS. Hak cipta dilindungi.</p><a href="{{ route('public.contact') }}">Kontak LPKA</a></div></div>
</footer>
