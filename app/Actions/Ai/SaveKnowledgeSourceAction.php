<?php

namespace App\Actions\Ai;

use App\Jobs\Ai\IndexKnowledgeSource;
use App\Models\KnowledgeSource;
use App\Models\User;
use App\Services\Ai\KnowledgeCatalog;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveKnowledgeSourceAction
{
    public function __construct(private KnowledgeCatalog $catalog, private AuditRecorder $audit) {}

    public function execute(User $actor, string $type, int $id, bool $active, ?KnowledgeSource $source = null, bool $synchronously = false): KnowledgeSource
    {
        Gate::forUser($actor)->authorize('manageAi');
        $document = $this->catalog->resolve($type, $id);
        if (($active || ! $source) && ! $document) {
            throw ValidationException::withMessages(['source_id' => 'Sumber publik aktif tidak tersedia.']);
        }

        $saved = DB::transaction(function () use ($actor, $type, $id, $active, $source, $document, $synchronously): KnowledgeSource {
            $source = $source ? KnowledgeSource::whereKey($source->id)->lockForUpdate()->firstOrFail() : KnowledgeSource::firstOrCreate(['source_type' => $type, 'source_id' => $id], ['title' => $document ? $document->title : '', 'visibility' => 'PUBLIC']);
            abort_unless($source->source_type === $type && $source->source_id === $id && $source->visibility === 'PUBLIC', 403);
            $source->update(['is_active' => $active, 'title' => $document ? $document->title : $source->title, 'index_status' => $active ? 'PENDING' : 'DISABLED']);
            if (! $active) {
                $source->chunks()->delete();
                $source->update(['checksum' => null, 'indexed_at' => null]);
            }
            $this->audit->record('AI_KNOWLEDGE_ELIGIBILITY_CHANGED', $actor, $source, null, ['is_active' => $active]);
            if ($active) {
                $this->audit->record('AI_KNOWLEDGE_REINDEX_REQUESTED', $actor, $source);
                if (! $synchronously) {
                    DB::afterCommit(function () use ($source, $actor): void {
                        try {
                            Bus::dispatch(new IndexKnowledgeSource($source->id, $actor->id));
                        } catch (\Throwable) {
                            KnowledgeSource::whereKey($source->id)->update(['index_status' => 'FAILED']);
                        }
                    });
                }
            }

            return $source;
        });

        if ($active && $synchronously) {
            try {
                Bus::dispatchSync(new IndexKnowledgeSource($saved->id, $actor->id));
            } catch (\Throwable) {
                KnowledgeSource::whereKey($saved->id)->update(['index_status' => 'FAILED']);
            }
        }

        return $saved->refresh();
    }
}
