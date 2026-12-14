@if($summary['missing'] > 0)
<aside class="ach-simple-notice" role="status"><span>Poin belum dapat dihitung. Periksa periode dan aturan poin.</span>@can('masters', \App\Models\Achievement::class)<a href="{{ route('achievements.index', ['tab' => 'settings']) }}#leaderboard-effective">Perbaiki</a>@endcan</aside>
@endif