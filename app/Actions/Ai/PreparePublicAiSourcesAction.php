<?php

namespace App\Actions\Ai;

use App\Models\KnowledgeSource;
use App\Models\User;
use App\Services\Ai\KnowledgeCatalog;
use Illuminate\Support\Facades\Gate;

class PreparePublicAiSourcesAction
{
    public function execute(User $actor): int
    {
        Gate::forUser($actor)->authorize('manageAi');
        $indexed = 0;
        foreach (['page', 'faq', 'division', 'service'] as $type) {
            foreach (app(KnowledgeCatalog::class)->starterIds($type) as $id) {
                $source = KnowledgeSource::where('source_type', $type)->where('source_id', $id)->first();
                if ($source && (! $source->is_active || $source->visibility !== 'PUBLIC')) {
                    continue; // Preserve the administrator's earlier withdrawals.
                }
                $source = app(SaveKnowledgeSourceAction::class)->execute($actor, $type, $id, true, $source, synchronously: true);
                if ($source->index_status === 'INDEXED') {
                    $indexed++;
                }
            }
        }

        return $indexed;
    }
}
