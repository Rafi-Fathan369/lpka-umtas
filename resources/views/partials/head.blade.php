<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@php
    $pageTitle = match ($title ?? null) {
        'Profile settings' => 'Profil akun',
        'Security settings' => 'Keamanan akun',
        'Appearance settings' => 'Tampilan akun',
        default => $title ?? null,
    };
    $pageInstitution = config('app.name', 'LPKA UMTAS') === 'Laravel' ? 'LPKA UMTAS' : config('app.name', 'LPKA UMTAS');
@endphp
<title>
    {{ filled($pageTitle) ? $pageTitle.' - '.$pageInstitution : $pageInstitution }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@if(request()->routeIs('profile.edit', 'security.edit'))
    <script>document.documentElement.classList.remove('dark'); document.documentElement.style.colorScheme = 'light';</script>
@else
    @fluxAppearance
@endif
