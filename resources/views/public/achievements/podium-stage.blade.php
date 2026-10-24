@if($publicAchievements['top'])
<div class="achievement-stage has-{{ count($publicAchievements['top']) }}" aria-label="Podium mahasiswa berprestasi">
    <svg class="achievement-stage-rays" viewBox="0 0 1000 420" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><g stroke="currentColor" stroke-width="1"><path d="m500 420-480-340m480 340L90 10m410 410L280 0m220 420L440 0m60 420L560 0m-60 420L720 0m-220 420L910 10m-410 410L980 80"/></g><path d="M70 379h860" stroke="currentColor"/></svg>
    <ol class="public-achievement-podium achievement-stage-list has-{{ count($publicAchievements['top']) }}" aria-label="Mahasiswa dengan poin tertinggi">
        @foreach($publicAchievements['top'] as $entry)
        <li class="achievement-stage-entry slot-{{ $loop->iteration }} medal-{{ min(3, $entry['position']) }}" data-podium-slot="{{ $loop->iteration }}">
            <div class="achievement-stage-person"><strong class="achievement-stage-name">{{ $entry['name'] }}</strong>
                @if($publicAchievements['names_published'])<p class="achievement-stage-program">{{ $entry['study_program'] ?: 'Program studi belum tersedia' }}</p>@endif
                <p class="public-achievement-points achievement-stage-points"><strong>{{ \App\Services\Achievements\PublicAchievementDisplay::points($entry['points_cents']) }}</strong><span>poin</span></p>
            </div>
            @include('public.achievements.trophy', ['trophyId' => 'achievement-trophy-'.$loop->iteration])
            <div class="achievement-stage-pedestal"><span>Peringkat</span><strong>{{ $entry['position'] }}</strong><small>{{ $entry['achievements'] }} prestasi terverifikasi</small></div>
        </li>
        @endforeach
    </ol>
</div>
@endif
