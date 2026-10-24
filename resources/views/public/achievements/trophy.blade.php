@php
    // Original vector artwork. No external mascot, photo or third-party artwork.
    $metal = match (min(3, $entry['position'])) {
        1 => ['#fff0b0', '#d9aa42', '#946622', '#ebc969'],
        2 => ['#f8fcff', '#aebdcb', '#66798b', '#d9e1e8'],
        default => ['#f9d6b5', '#bf8a5c', '#795033', '#dfb18a'],
    };
@endphp
<svg class="achievement-stage-trophy" viewBox="0 0 220 180" fill="none" aria-hidden="true" focusable="false">
    <defs><linearGradient id="{{ $trophyId }}" x1="59" y1="20" x2="162" y2="119" gradientUnits="userSpaceOnUse"><stop stop-color="{{ $metal[0] }}"/><stop offset=".38" stop-color="{{ $metal[1] }}"/><stop offset=".72" stop-color="{{ $metal[3] }}"/><stop offset="1" stop-color="{{ $metal[2] }}"/></linearGradient></defs>
    <ellipse cx="110" cy="163" rx="64" ry="8" fill="#102b4a" opacity=".12"/>
    <path d="M69 38H45v17c0 26 15 39 37 40l-6-14c-13-2-19-11-19-26v-5h12V38ZM151 38h24v17c0 26-15 39-37 40l6-14c13-2 19-11 19-26v-5h-12V38Z" fill="url(#{{ $trophyId }})" stroke="{{ $metal[2] }}" stroke-width="1.5"/>
    <path d="M65 27h90v23c0 39-16 65-45 65S65 89 65 50V27Z" fill="url(#{{ $trophyId }})" stroke="{{ $metal[2] }}" stroke-width="1.5"/>
    <path d="M78 36v18c0 21 5 37 14 46" stroke="{{ $metal[0] }}" stroke-opacity=".8" stroke-width="5" stroke-linecap="round"/>
    <ellipse cx="110" cy="28" rx="45" ry="7" fill="{{ $metal[0] }}" stroke="{{ $metal[1] }}" stroke-width="2"/>
    <path d="M103 112h14v26h-14zM89 136h42l9 12H80l9-12Z" fill="url(#{{ $trophyId }})" stroke="{{ $metal[2] }}"/>
    <path d="M78 148h64v10H78z" fill="#183a60"/><path d="M78 148h64v3H78z" fill="{{ $metal[1] }}"/>
    <path d="m110 55 5.9 12 13.2 1.9-9.6 9.3 2.3 13.2-11.8-6.2-11.8 6.2 2.3-13.2-9.6-9.3 13.2-1.9 5.9-12Z" fill="{{ $metal[0] }}" stroke="{{ $metal[2] }}" stroke-width="1.5"/>
</svg>
