@if($publicAchievements['visible'])
<section id="division-achievements" class="division-section public-achievements public-leaderboard" aria-labelledby="public-achievements-heading" data-division-reveal>
    <header class="public-achievements-heading"><div><p class="public-eyebrow">Capaian mahasiswa UMTAS</p><h2 id="public-achievements-heading">Prestasi Mahasiswa</h2><p class="public-achievements-intro">Apresiasi capaian mahasiswa Universitas Muhammadiyah Tasikmalaya melalui prestasi akademik maupun nonakademik.</p></div><span class="public-achievement-emblem" aria-hidden="true"><flux:icon.trophy/></span></header>
        <dl class="public-achievement-stats" aria-label="Statistik prestasi terverifikasi pada lingkup dan tahun ajaran terpilih">
            @foreach(['total' => ['Total Prestasi Terverifikasi', 'trophy'], 'students' => ['Mahasiswa Berprestasi', 'users'], 'national' => ['Prestasi Nasional', 'academic-cap'], 'international' => ['Prestasi Internasional', 'globe-alt']] as $key => [$label, $icon])
            <div><dt><flux:icon :name="$icon" aria-hidden="true"/>{{ $label }}</dt><dd>{{ isset($publicAchievements['stats'][$key]) ? number_format($publicAchievements['stats'][$key], 0, ',', '.') : '—' }}</dd></div>
            @endforeach
        </dl>
    <div class="public-achievement-board">
        <header class="public-achievement-board-heading"><div><p class="public-eyebrow">Poin Internal LPKA</p><h3>Leaderboard Mahasiswa Berprestasi</h3><p class="public-achievement-year">{{ $publicAchievements['period'] ? 'Tahun Ajaran '.$publicAchievements['period']['name'] : 'Tahun ajaran belum ditetapkan' }}</p><span class="public-achievement-semesters">Semester Ganjil & Genap</span></div>
        @if($publicAchievements['periods'])
        <form method="GET" action="{{ route('public.division', $division->slug) }}#division-achievements" class="public-achievement-filter" data-public-achievement-filter>
            <label for="public-achievement-year">Tahun Ajaran</label><div><select id="public-achievement-year" name="academic_year_id">@foreach($publicAchievements['periods'] as $period)<option value="{{ $period['id'] }}" @selected(($publicAchievements['period']['id'] ?? null) === $period['id'])>{{ $period['name'] }}</option>@endforeach</select><button class="public-button" type="submit">Tampilkan</button></div>
        </form>
        @endif</header>

        @if(!$publicAchievements['ready'])<div class="public-achievement-empty"><flux:icon.academic-cap class="public-achievement-icon"/><h4>Pemeringkatan belum tersedia.</h4><p>Poin ditampilkan setelah aturan tahun ajaran ini disetujui dan berlaku.</p></div>
        @elseif(!$publicAchievements['top'])<div class="public-achievement-empty"><flux:icon.trophy class="public-achievement-icon"/><h4>Setiap capaian memiliki tempat di sini</h4><p>Belum ada prestasi terverifikasi yang memenuhi pemeringkatan tahun ajaran ini.</p></div>
        @else
            @include('public.achievements.podium-stage')
            @if($publicAchievements['rows']->total() > 0)
            <div class="public-achievement-table" role="region" aria-label="Daftar peringkat mahasiswa berprestasi setelah podium" tabindex="0"><table><caption>Peringkat berikutnya · {{ $publicAchievements['scope_label'] }}</caption><thead><tr><th scope="col">Peringkat</th><th scope="col">Nama Mahasiswa</th><th scope="col">Program Studi</th><th scope="col">Jumlah Prestasi</th><th scope="col">Total Poin</th></tr></thead><tbody>
            @forelse($publicAchievements['rows'] as $entry)<tr><td data-label="Peringkat"><span class="public-achievement-rank">{{ $entry['position'] }}</span></td><th scope="row">{{ $entry['name'] }}</th><td data-label="Program Studi">{{ $entry['study_program'] ?: ($publicAchievements['names_published'] ? 'Belum tersedia' : 'Disamarkan') }}</td><td data-label="Prestasi">{{ $entry['achievements'] }}</td><td data-label="Total Poin">{{ \App\Services\Achievements\PublicAchievementDisplay::points($entry['points_cents']) }} poin</td></tr>
            @empty<tr><td colspan="5">Tidak ada peringkat pada halaman ini.</td></tr>@endforelse
            </tbody></table></div>
            @if($publicAchievements['rows']->hasPages())<div class="public-pagination">{{ $publicAchievements['rows']->links() }}</div>@endif
            @endif
        @endif
        @if($publicAchievements['mine'] !== null)
        <aside class="achievement-personal-position" aria-labelledby="achievement-my-position"><span class="achievement-personal-icon" aria-hidden="true"><flux:icon.academic-cap/></span><div><h4 id="achievement-my-position">Posisi Saya</h4>
            @if($publicAchievements['mine']['position'] !== null)<p>Kamu berada di <strong>peringkat {{ $publicAchievements['mine']['position'] }}</strong> pada tingkat {{ $publicAchievements['scope_label'] }} untuk tahun ajaran {{ $publicAchievements['period']['name'] }} dengan total <strong>{{ \App\Services\Achievements\PublicAchievementDisplay::points($publicAchievements['mine']['points_cents']) }} poin</strong>.</p>
            @else<p>Belum ada poin Anda pada lingkup dan tahun ajaran ini.</p>@endif
        </div></aside>
        @endif
        <footer class="public-achievement-explanation"><p>Poin Internal LPKA, bukan skor resmi SIMKATMAWA. Poin sama memperoleh peringkat yang sama.</p><p>Peringkat universitas mengikuti tahun ajaran yang dipilih.</p></footer>
    </div>
</section>
@endif
