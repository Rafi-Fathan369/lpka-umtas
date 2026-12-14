@php
    $widgetTitle = $widgetTitle ?? 'Asisten LPKA';
    $widgetSubtitle = $widgetSubtitle ?? 'Informasi & layanan LPKA UMTAS';
    $fallbackUrl = $fallbackUrl ?? route('ai.public');
@endphp
<aside class="ai-widget" data-ai-widget data-panel-url="{{ $panelUrl ?? route('ai.panel') }}" @if($followFilters ?? false) data-follow-filters @endif @if(request()->routeIs('ai.public')) data-auto-open @endif>
    <a href="{{ $fallbackUrl }}" class="ai-widget-launcher" data-ai-toggle aria-haspopup="dialog" aria-controls="lpka-ai-panel" aria-expanded="false"><x-sidebar-icon name="{{ ($followFilters ?? false) ? 'trophy' : 'comment' }}"/><span>{{ $launcherLabel ?? 'Tanya LPKA' }}<small>{{ $launcherSubtitle ?? 'Asisten informasi' }}</small></span></a>
    <section id="lpka-ai-panel" class="ai-widget-panel" data-ai-panel role="dialog" aria-modal="false" aria-labelledby="lpka-ai-title" hidden>
        <header class="ai-widget-header"><span class="ai-widget-mark"><x-sidebar-icon name="comment"/></span><div><h2 id="lpka-ai-title">{{ $widgetTitle }}</h2><p>{{ $widgetSubtitle }}</p></div><button type="button" data-ai-expand aria-label="Perbesar percakapan" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg></button><button type="button" data-ai-close aria-label="Tutup {{ $widgetTitle }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg></button></header>
        <div class="ai-widget-content" data-ai-panel-content><p class="ai-widget-loading" data-ai-panel-status role="status">Menyiapkan asisten…</p></div>
        <div class="ai-widget-retry" data-ai-panel-retry hidden><button type="button" data-ai-retry>Coba lagi</button><a href="{{ $fallbackUrl }}">Buka halaman bantuan</a></div>
    </section>
</aside>
