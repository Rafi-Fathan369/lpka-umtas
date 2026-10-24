@if($publicAchievements['top'])
<ol class="public-achievement-podium has-{{ count($publicAchievements['top']) }}" aria-label="Mahasiswa dengan poin tertinggi">
    @foreach($publicAchievements['top'] as $entry)
    <li class="public-achievement-place is-rank-{{ min(3, $entry['position']) }}">
        <div class="public-achievement-medal"><flux:icon.trophy class="public-achievement-icon"/><span>Peringkat <strong>{{ $entry['position'] }}</strong></span></div>
        <div class="public-achievement-person"><strong class="public-achievement-name">{{ $entry['name'] }}</strong>
        @if($publicAchievements['names_published'])<p class="public-achievement-program">{{ $entry['study_program'] ?: 'Program studi belum tersedia' }}</p>@endif</div>
        <div class="public-achievement-score"><p class="public-achievement-points"><strong>{{ \App\Services\Achievements\PublicAchievementDisplay::points($entry['points_cents']) }}</strong><span>poin</span></p>
        <p class="public-achievement-count">{{ $entry['achievements'] }} prestasi terverifikasi</p></div>
    </li>
    @endforeach
</ol>
@endif
