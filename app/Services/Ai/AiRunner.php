<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\DTOs\Ai\AiRequest;
use App\DTOs\Ai\AiResult;
use App\DTOs\Ai\KnowledgeSnippet;
use App\Http\Requests\Ai\AiPromptRequest;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class AiRunner
{
    public const FEATURES = ['chat', 'faq', 'recommendation', 'document_summary', 'document_check', 'report', 'questionnaire', 'achievement_analysis'];

    public function __construct(private AiRegistry $registry, private AiBudget $budget) {}

    /** @param list<KnowledgeSnippet> $sources
     * @param  list<array{role: string, content: string}>  $history
     */
    public function run(string $feature, ?User $user, string $question, array $sources, string $scope, array $history = []): AiResult
    {
        abort_unless(in_array($feature, self::FEATURES, true), 403);
        if ($user) {
            Gate::forUser($user)->authorize('useAi');
        }
        Validator::make(['history' => $history], AiPromptRequest::historyRules($feature === 'chat'))->validate();
        if (! $this->registry->enabled()) {
            return $this->record($feature, $user, new AiResult('DISABLED', 'Fitur AI belum dikonfigurasi.'), 'DISABLED');
        }
        if ($sources === [] && $feature !== 'chat') {
            return $this->record($feature, $user, new AiResult('UNAVAILABLE', 'Informasi sumber belum tersedia.'), 'NO_SOURCES');
        }
        $contextLength = array_sum(array_map(fn ($s) => mb_strlen($s->content) + mb_strlen($s->reference->title), $sources));
        if (mb_strlen($question) > AiLimits::get('prompt_chars', 1000, 2000) || $contextLength > AiLimits::get('context_chars', 12000, 20000) || count($sources) > 8) {
            return $this->record($feature, $user, new AiResult('BLOCKED', 'Materi melebihi batas bantuan AI.'), 'CONTENT_LIMIT');
        }
        $start = hrtime(true);
        try {
            if (! $this->budget->reserve($user ? 'user:'.$user->id : 'public:'.$scope)) {
                return $this->record($feature, $user, new AiResult('BLOCKED', 'Batas penggunaan AI harian tercapai.'), 'DAILY_LIMIT');
            }
            $tokens = $feature === 'chat' ? AiLimits::get('chat_output_tokens', 1600, 2000) : AiLimits::get('output_tokens', 800, 2000);
            $generation = app(AiProvider::class)->generate(new AiRequest($feature, $question, $sources, $tokens, $history));
            $maxChars = $feature === 'chat' ? AiLimits::get('chat_output_chars', 10000, 12000) : AiLimits::get('output_chars', 6000, 12000);
            if ($generation->text === '' || ! mb_check_encoding($generation->text, 'UTF-8') || mb_strlen($generation->text) > $maxChars
                || count($generation->suggestions) > 10 || count($generation->sourceIndices) > 8
                || preg_match('/https?:\/\//i', $generation->text.implode(' ', $generation->suggestions))
                || ($feature === 'document_check' && preg_match('/\b(APPROVED|REJECTED|PASSED|FAILED|DISETUJUI|DITOLAK|LULUS|GAGAL)\b/i', $generation->text.implode(' ', $generation->suggestions)))) {
                throw new \RuntimeException('Invalid AI output.');
            }
            $references = [];
            foreach ($generation->sourceIndices as $index) {
                if (! isset($sources[$index])) {
                    throw new \RuntimeException('Invalid AI reference.');
                }
                $references[$sources[$index]->reference->url] = $sources[$index]->reference;
            }
            if ($references === [] && $feature !== 'chat') {
                throw new \RuntimeException('Missing AI references.');
            }
            foreach ($generation->suggestions as $suggestion) {
                if (mb_strlen($suggestion) > 500) {
                    throw new \RuntimeException('Invalid AI suggestion.');
                }
            }

            $text = $generation->text;
            $suggestions = $generation->suggestions;
            if ($feature === 'recommendation') {
                $facts = [];
                foreach (array_unique($generation->sourceIndices) as $index) {
                    if ($sources[$index]->reference->type !== 'service') {
                        throw new \RuntimeException('Invalid service candidate.');
                    }
                    $facts[] = $sources[$index]->reference->title."\n".mb_substr($sources[$index]->content, 0, 800);
                }
                $text = "Kandidat layanan berdasarkan kecocokan kebutuhan dengan informasi layanan. Periksa persyaratan melalui tautan sumber; pilihan akhir tetap dilakukan pemohon.\n\n".implode("\n\n", $facts);
                $suggestions = []; // Service names/requirements are rendered from approved facts, never invented prose.
            }

            return $this->record($feature, $user, new AiResult('SUCCESS', $text, array_values($references), $suggestions, $feature === 'chat' && $references === [] ? 'general' : 'source'), null,
                count($sources), (int) ((hrtime(true) - $start) / 1000000), $generation->inputUnits, $generation->outputUnits);
        } catch (\Throwable) {
            return $this->record($feature, $user, new AiResult('FAILED', 'Bantuan AI sementara tidak tersedia. Proses layanan tetap dapat digunakan.'), 'PROVIDER_ERROR', count($sources), (int) ((hrtime(true) - $start) / 1000000));
        }
    }

    public function record(string $feature, ?User $user, AiResult $result, ?string $code = null, int $sources = 0, int $duration = 0, ?int $input = null, ?int $output = null): AiResult
    {
        if (! in_array($feature, self::FEATURES, true) || ! in_array($result->status, ['SUCCESS', 'DISABLED', 'FALLBACK', 'FAILED', 'BLOCKED', 'UNAVAILABLE'], true)
            || ($code !== null && ! in_array($code, ['DISABLED', 'NO_SOURCES', 'CONTENT_LIMIT', 'DAILY_LIMIT', 'PROVIDER_ERROR', 'CONFIDENTIAL', 'PRIVATE_CONTENT_DISABLED', 'UNSUPPORTED_DOCUMENT'], true))) {
            throw new \InvalidArgumentException('Metadata penggunaan AI tidak valid.');
        }
        try {
            AiUsageLog::create(['user_id' => $user?->id, 'feature' => $feature, 'provider' => $this->registry->driver(), 'model' => $this->registry->model(),
                'status' => $result->status, 'source_count' => min(8, max(0, $sources)), 'duration_ms' => min(60000, max(0, $duration)), 'error_code' => $code,
                'input_units' => $input === null ? null : min(100000, max(0, $input)), 'output_units' => $output === null ? null : min(100000, max(0, $output))]);
        } catch (\Throwable) {
            // Technical logging failure cannot affect submissions, histories, or decisions.
        }

        return $result;
    }
}
