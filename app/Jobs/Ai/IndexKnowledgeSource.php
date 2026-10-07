<?php

namespace App\Jobs\Ai;

use App\Models\KnowledgeSource;
use App\Models\User;
use App\Services\Ai\AiLimits;
use App\Services\Ai\KnowledgeCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class IndexKnowledgeSource implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    /** @var list<int> */
    public array $backoff = [30];

    public function __construct(public int $sourceId, public int $actorId)
    {
        $this->onQueue('ai');
    }

    public function handle(KnowledgeCatalog $catalog): void
    {
        try {
            DB::transaction(function () use ($catalog): void {
                $source = KnowledgeSource::whereKey($this->sourceId)->lockForUpdate()->first();
                $actor = User::find($this->actorId);
                if (! $source || ! $source->is_active || $source->visibility !== 'PUBLIC') {
                    return;
                }
                $document = $actor && Gate::forUser($actor)->allows('manageAi') ? $catalog->resolve($source->source_type, $source->source_id) : null;
                if (! $document) {
                    $source->chunks()->delete();
                    $source->update(['index_status' => 'FAILED', 'checksum' => null, 'indexed_at' => null]);

                    return;
                }
                $source->chunks()->delete();
                $size = AiLimits::get('chunk_chars', 1500, 2000);
                for ($offset = 0, $index = 0; $offset < mb_strlen($document->content); $offset += $size, $index++) {
                    $source->chunks()->create(['chunk_index' => $index, 'content' => mb_substr($document->content, $offset, $size)]);
                }
                $source->update(['title' => $document->title, 'checksum' => $document->checksum(), 'indexed_at' => now(), 'index_status' => 'INDEXED']);
            });
        } catch (\Throwable) {
            throw new \RuntimeException('AI_INDEX_UNAVAILABLE'); // No raw cause in failed-job storage.
        }
    }

    public function failed(?\Throwable $exception): void
    {
        KnowledgeSource::whereKey($this->sourceId)->where('is_active', true)->update(['index_status' => 'FAILED']);
    }
}
