<section class="ach-panel">
    <header class="ach-section-title"><div><p class="ach-kicker">POIN INTERNAL LPKA · BUKAN SKOR RESMI SIMKATMAWA</p><h2>Leaderboard {{ $leaderboardPeriod?->name ?? 'tahun ajaran' }}</h2><p>Satu tahun ajaran mencakup ganjil dan genap. Poin sama mendapat peringkat sama (1, 2, 2, 4).</p></div></header>
    @if($leaderboardPeriod?->policy)<p class="ach-caption">Kebijakan v{{ $leaderboardPeriod->policy->version }} · {{ $leaderboardPeriod->policy->name }} · Kelompok: {{ $leaderboardPeriod->policy->group_method === 'FULL' ? 'poin penuh per anggota' : 'dibagi rata per anggota' }}{{ $leaderboardPeriod->is_closed ? ' · Periode ditutup' : '' }}</p>@endif
    @if($role === 'student')<div class="ach-personal-score"><span>Peringkat saya <strong>{{ $myRank->position ?? '—' }}</strong></span><span>Poin saya <strong>{{ number_format(($myRank->total_cents ?? 0) / 100, 2, ',', '.') }}</strong></span></div>@endif
    @if(!$leaderboardPeriod?->policy)<p class="ach-warning">Leaderboard belum dipublikasikan. Tahun ajaran dan kebijakan poin perlu dikonfigurasi oleh Super Admin.</p>
    @elseif($role === 'student' && !$leaderboardPeriod->student_publication)<p class="ach-caption">Leaderboard umum belum dipublikasikan. Ringkasan pribadi Anda tetap tersedia.</p>@endif
    @include('achievements.score-notice', ['summary' => $pointSummary])
    <div class="ach-table-wrap"><table class="ach-table"><thead><tr><th>Peringkat</th><th>Mahasiswa</th><th>Prestasi terverifikasi</th><th>Poin internal</th></tr></thead><tbody>
    @forelse($leaderboard as $row)<tr><td><span class="ach-rank">{{ $row['position'] }}</span></td><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['achievements'] }}</td><td><strong>{{ number_format($row['points_cents'] / 100, 2, ',', '.') }}</strong></td></tr>
    @empty<tr><td colspan="4"><div class="ach-empty"><flux:icon.trophy class="size-8"/><h3>Belum ada peringkat yang dapat ditampilkan</h3><p>Hanya prestasi terverifikasi, bertanggal dalam periode, memakai kebijakan aktif, dan terhubung ke akun mahasiswa yang dihitung.</p></div></td></tr>@endforelse
    </tbody></table></div>{{ $leaderboard->links() }}
</section>
