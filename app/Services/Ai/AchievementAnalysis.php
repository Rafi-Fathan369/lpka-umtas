<?php

namespace App\Services\Ai;

use App\DTOs\Ai\AiResult;
use App\DTOs\Ai\KnowledgeSnippet;
use App\DTOs\Ai\SourceReference;
use App\Http\Requests\Ai\AiAchievementRequest;
use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\User;
use App\Services\Achievements\AchievementAccess;
use App\Services\Achievements\AchievementQuery;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class AchievementAnalysis
{
    public function __construct(private AchievementQuery $query, private AiRunner $runner, private AiDataMinimizer $minimizer) {}

    /** @param array<string, mixed> $filters */
    public function answer(User $actor, string $question, array $filters): AiResult
    {
        Gate::forUser($actor)->authorize('analyze', Achievement::class);
        $request = new AiAchievementRequest([...$filters, 'question' => $question, 'feature' => 'achievement_analysis']);
        $filters = Validator::make($request->all(), $request->rules())->validate();
        unset($filters['question'], $filters['feature'], $filters['page']);
        $role = app(AchievementAccess::class)->role($actor);
        $statistics = $this->query->statistics($actor, $filters);
        if ($statistics['totals']['total'] === 0) {
            return $this->runner->record('achievement_analysis', $actor, new AiResult('UNAVAILABLE', 'Belum ada prestasi sesuai filter dan hak akses Anda. Ubah filter atau lengkapi pencatatan prestasi terlebih dahulu.'), 'NO_SOURCES');
        }
        $reference = new SourceReference('Statistik prestasi sesuai filter dan hak akses', 'achievement', route('achievements.index', [...$filters, 'tab' => 'analytics']));
        $data = $this->aggregate($statistics, $filters, $role === 'student');
        $limit = AiLimits::get('context_chars', 12000, 20000) - mb_strlen($reference->title);
        $content = $this->encode($data);
        while (mb_strlen($content) > $limit) {
            $largest = null;
            foreach (array_keys($data['groups']) as $key) {
                if (count($data['groups'][$key]['rows']) > ($largest === null ? 0 : count($data['groups'][$largest]['rows']))) {
                    $largest = $key;
                }
            }
            if ($largest === null) {
                break;
            }
            array_pop($data['groups'][$largest]['rows']);
            $data['groups'][$largest]['truncated'] = true;
            $content = $this->encode($data);
        }

        $question = $this->minimizer->text($question, [$actor->name, $actor->email, $actor->nim, $actor->phone]);
        $result = $this->runner->run('achievement_analysis', $actor, $question, [new KnowledgeSnippet($content, $reference)], '');
        $current = User::whereKey($actor->id)->firstOrFail();
        Gate::forUser($current)->authorize('analyze', Achievement::class);
        abort_unless(app(AchievementAccess::class)->role($current) === $role && $current->division_id === $actor->division_id, 403);
        if ($result->status === 'SUCCESS' && serialize($statistics) !== serialize($this->query->statistics($current, $filters))) {
            return new AiResult('UNAVAILABLE', 'Data prestasi telah berubah selama analisis. Perbarui statistik dan ajukan pertanyaan kembali.');
        }

        return $result;
    }

    /** @param array<string, mixed> $statistics
     * @param  array<string, mixed>  $filters
     * @return array{scope: string, filters: array<string, mixed>, totals: array<string, mixed>, groups: array<string, array{rows: list<array<string, mixed>>, total_rows: int, truncated: bool}>, counting_notes: list<string>}
     */
    private function aggregate(array $statistics, array $filters, bool $student): array
    {
        $context = [
            'status' => filled($filters['status'] ?? null) ? $filters['status'] : 'PENDING dan VERIFIED',
            'year' => filled($filters['year'] ?? null) ? $filters['year'] : 'Semua tahun kegiatan',
            'academic_year' => filled($filters['academic_year_id'] ?? null) ? $this->label(AchievementAcademicYear::whereKey($filters['academic_year_id'])->firstOrFail()->name) : 'Semua tahun ajaran',
            'study_program' => filled($filters['study_program'] ?? null) ? $this->label($filters['study_program']) : 'Semua prodi dalam cakupan',
            'date_from' => $filters['date_from'] ?? null, 'date_to' => $filters['date_to'] ?? null,
            'archived_only' => ($filters['archived'] ?? '0') === '1' && ($filters['deleted'] ?? '0') !== '1', 'deleted_only' => ($filters['deleted'] ?? '0') === '1',
            'correction_required' => $filters['correction_required'] ?? null,
            'search_is_applied' => filled($filters['q'] ?? null),
        ];
        foreach (['level', 'category', 'rank', 'participation'] as $group) {
            $context[$group] = filled($filters[$group.'_id'] ?? null) ? $this->label(AchievementOption::whereKey($filters[$group.'_id'])->firstOrFail()->name) : 'Semua';
        }
        $groups = [];
        foreach (['levels', 'categories', 'ranks', 'years', 'academic_years', 'programs'] as $key) {
            $all = $statistics[$key];
            $rows = [];
            $selected = in_array($key, ['years', 'academic_years'], true) ? array_slice($all, -12) : array_slice($all, 0, 12);
            foreach ($selected as $row) {
                $entry = ['label' => $this->label((string) $row['label']), 'total' => $row['total'], 'verified' => $row['verified'], 'pending' => $row['pending']];
                foreach (['students', 'classification'] as $extra) {
                    if (isset($row[$extra])) {
                        $entry[$extra] = $row[$extra];
                    }
                }
                $rows[] = $entry;
            }
            $groups[$key] = ['rows' => $rows, 'total_rows' => count($all), 'truncated' => count($all) > count($rows)];
        }

        return [
            'scope' => $student ? 'Hanya prestasi milik atau terkait akun pemohon' : 'Rekap institusi sesuai akses modul Prestasi',
            'filters' => $context, 'totals' => $statistics['totals'], 'groups' => $groups,
            'counting_notes' => [
                'Semua angka dihitung aplikasi dan mengikuti filter; pertanyaan tidak mengubah filter atau hak akses.',
                'PENDING berarti belum diverifikasi. Jangan menyebutnya terverifikasi. Total nasional/internasional mengikuti status terpilih; hitungan terverifikasi tersedia pada baris level.',
                'Satu prestasi kelompok dihitung sekali. Mahasiswa unik menggunakan NIM unik tanpa mengirim NIM.',
                'Satu prestasi lintas prodi dapat dihitung sekali pada masing-masing prodi; jumlah prodi dapat melebihi total institusi. NIM unik per level juga dapat tumpang tindih.',
                'Kelompok yang truncated hanya cuplikan; jangan menganggapnya seluruh data. Tren menampilkan paling banyak 12 periode terbaru, tanpa mengisi tahun yang tidak tersedia dengan nol.',
                'Tidak ada nama mahasiswa, NIM, dokumen bukti, poin individu atau leaderboard di sumber ini. Jangan menebak data itu atau mengarang penyebab perubahan.',
                'Ringkas angka dan tren secara netral, bedakan fakta dan saran. Tidak ada keputusan verifikasi, perubahan nilai, atau keputusan resmi oleh AI.',
            ],
        ];
    }

    private function label(string $text): string
    {
        return $this->minimizer->text(mb_substr($text, 0, 160));
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
