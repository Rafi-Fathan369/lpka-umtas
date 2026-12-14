@php
    $setting = $leaderboardSettings;
    $period = $setting['period'];
    $matrix = old('rules', $setting['matrix']);
    $showPoints = collect($errors->keys())->contains(fn($key) => str_starts_with($key, 'rules.'));
@endphp
<form method="POST" action="{{ route('achievements.settings', 'save') }}" class="ach-leaderboard-settings" data-leaderboard-settings data-initial-approved="{{ $setting['approved'] ? '1' : '0' }}" data-initial-values="{{ json_encode(['effective_on' => $setting['effective'], 'group_method' => $setting['policy']?->group_method, 'starts_on' => $period?->starts_on->format('Y-m-d'), 'ends_on' => $period?->ends_on->format('Y-m-d'), 'rules' => $setting['matrix']]) }}">
@csrf
<input type="hidden" name="state_token" value="{{ old('state_token', $setting['token']) }}">
<input type="hidden" name="approval_confirmed" value="0" data-leaderboard-approved>
@if($pointSummary['missing'])<p class="ach-simple-notice" role="status">Poin belum dapat dihitung. Periksa periode dan aturan poin.</p>@endif
<section class="ach-simple-section" data-leaderboard-section="year">
<header><span>01</span><h2>Tahun Ajaran</h2></header>
<div class="ach-year-select"><label>Tahun ajaran<select name="academic_year_id" data-leaderboard-year data-url="{{ route('achievements.index', ['tab' => 'settings']) }}"><option value="">Tambah tahun ajaran</option>@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected($period?->id === $year->id)>{{ $year->name }}</option>@endforeach</select></label><a class="ach-button" href="{{ route('achievements.index', ['tab' => 'settings', 'new_year' => 1]) }}">Tambah tahun ajaran</a></div>
@if(!$period)<label>Nama tahun ajaran<input name="year_name" value="{{ old('year_name') }}" maxlength="100" placeholder="Contoh: 2026/2027" required></label>@endif
<div class="ach-field-grid"><label>Tanggal mulai<input type="date" name="starts_on" value="{{ old('starts_on', $period?->starts_on->format('Y-m-d')) }}" required></label><label>Tanggal selesai<input type="date" name="ends_on" value="{{ old('ends_on', $period?->ends_on->format('Y-m-d')) }}" required></label></div>
</section>
<section class="ach-simple-section" data-leaderboard-section="points">
<header><span>02</span><h2>Poin Prestasi</h2></header>
<div class="ach-point-overview"><div><p>{{ $setting['approved'] ? 'Poin nasional' : 'Usulan poin nasional' }}</p><strong>Juara I {{ $matrix['FIRST']['NATIONAL'] }} <span>·</span> Juara II {{ $matrix['SECOND']['NATIONAL'] }} <span>·</span> Apresiasi {{ $matrix['APPRECIATION']['NATIONAL'] }}</strong></div><button class="ach-button" type="button" data-leaderboard-points-toggle aria-expanded="{{ $showPoints ? 'true' : 'false' }}" aria-controls="leaderboard-point-table">Ubah Tabel Poin</button></div>
<div id="leaderboard-point-table" @if(!$showPoints) hidden @endif>
<div class="ach-table-wrap"><table class="ach-table ach-point-matrix"><caption>Poin internal LPKA</caption><thead><tr><th>Capaian</th>@foreach(['Kota', 'Provinsi', 'Nasional', 'Internasional'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
@foreach(['FIRST' => 'Juara I', 'SECOND' => 'Juara II', 'THIRD' => 'Juara III', 'HOPE_1' => 'Harapan I', 'HOPE_2' => 'Harapan II', 'HOPE_3' => 'Harapan III', 'APPRECIATION' => 'Apresiasi / Juara Umum', 'PARTICIPANT' => 'Peserta'] as $rank => $label)<tr><th scope="row">{{ $label }}</th>@foreach(array_keys(\App\Services\Achievements\AchievementScoring::LEVELS) as $level)<td><input type="number" min="0" max="1000000" name="rules[{{ $rank }}][{{ $level }}]" value="{{ $matrix[$rank][$level] }}" aria-label="{{ $label }} {{ $level }}" required></td>@endforeach</tr>@endforeach
</tbody></table></div></div>
<div class="ach-field-grid"><label>Aturan poin kelompok<select name="group_method" required><option value="">Pilih aturan</option><option value="FULL" @selected(old('group_method', $setting['policy']?->group_method) === 'FULL')>Poin penuh untuk setiap anggota</option><option value="SPLIT" @selected(old('group_method', $setting['policy']?->group_method) === 'SPLIT')>Poin dibagi rata ke seluruh anggota</option></select></label><label>Berlaku mulai<input id="leaderboard-effective" type="date" name="effective_on" value="{{ old('effective_on', $setting['effective']) }}" required></label></div>
</section>
<section class="ach-simple-section" data-leaderboard-section="display">
<header><span>03</span><h2>Tampilan Leaderboard</h2></header>
<input type="hidden" name="student_publication" value="0"><label class="ach-check"><input type="checkbox" name="student_publication" value="1" @checked(old('student_publication', $period?->student_publication ?? false))>Tampilkan ke Mahasiswa</label>
<input type="hidden" name="public_publication" value="0"><label class="ach-check"><input type="checkbox" name="public_publication" value="1" @checked(old('public_publication', $period?->public_publication ?? false))>Tampilkan di Website Publik</label>
<input type="hidden" name="show_public_identity" value="0"><label class="ach-check"><input type="checkbox" name="show_public_identity" value="1" data-public-identity-toggle data-initial-names="{{ $period?->public_identity_mode === 'NAME' ? '1' : '0' }}" @checked(old('show_public_identity', $period?->public_identity_mode === 'NAME'))>Tampilkan Nama dan Program Studi</label>
<label class="ach-check" data-public-identity-consent @if(!old('show_public_identity') || $period?->public_identity_mode === 'NAME') hidden @endif><input type="checkbox" name="public_identity_approved" value="1" @checked(old('public_identity_approved'))>Publikasi identitas peserta pada tahun ajaran ini sudah memiliki persetujuan atau dasar publikasi institusi.</label>
<p class="ach-privacy-note">NIM tetap privat. Tanpa izin publikasi, peserta ditampilkan dengan alias.</p>
</section>
<div class="ach-settings-save"><button class="ach-button ach-primary" type="submit">SIMPAN PENGATURAN</button><p data-leaderboard-saving hidden role="status">Menyimpan pengaturan…</p></div>
<dialog class="ach-delete-dialog ach-settings-dialog" data-leaderboard-confirm aria-labelledby="leaderboard-confirm-title" data-confirm-error="{{ $errors->has('approval_confirmed') ? '1' : '0' }}">
<h2 id="leaderboard-confirm-title">{{ $setting['approved'] ? 'Perbarui poin leaderboard?' : 'Aturan sudah disetujui LPKA?' }}</h2>
<p>{{ $setting['approved'] ? 'Poin pada tahun ajaran ini akan diperbarui sesuai pengaturan yang dipilih.' : 'Lanjutkan hanya jika aturan poin dan tanggal berlakunya sudah disetujui LPKA.' }}</p>
<div class="ach-actions"><button class="ach-button" type="button" data-leaderboard-cancel>Batal</button><button class="ach-button ach-primary" type="button" data-leaderboard-apply>Ya, Terapkan</button></div>
</dialog>
<noscript><label class="ach-check"><input type="checkbox" name="approval_confirmed" value="1">Aturan/perubahan poin ini sudah disetujui LPKA.</label><style>#leaderboard-point-table[hidden]{display:block!important}[data-public-identity-consent][hidden]{display:flex!important}</style></noscript>
</form>
