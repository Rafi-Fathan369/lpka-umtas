<?php

namespace App\Services\Ai;

use App\Contracts\Ai\KnowledgeRetriever;
use App\DTOs\Ai\KnowledgeSnippet;
use App\DTOs\Ai\SourceReference;
use App\Models\KnowledgeChunk;
use Illuminate\Database\Eloquent\Builder;

class KnowledgeSearch implements KnowledgeRetriever
{
    public function __construct(private KnowledgeCatalog $catalog) {}

    /** @return list<KnowledgeSnippet> */
    public function search(string $question, bool $servicesOnly = false): array
    {
        $words = array_values(array_filter(array_unique(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($question)) ?: []),
            fn ($word) => mb_strlen($word) >= 3 && ! in_array($word, ['yang', 'dan', 'untuk', 'saya', 'apa', 'bagaimana', 'ingin', 'dengan'], true)));
        $words = array_slice($words, 0, 10);
        if ($words === []) {
            return [];
        }
        $chunks = KnowledgeChunk::with('source')->whereHas('source', function (Builder $q) use ($servicesOnly): void {
            $q->where('is_active', true)->where('visibility', 'PUBLIC')->where('index_status', 'INDEXED');
            if ($servicesOnly) {
                $q->where('source_type', 'service');
            }
        })->where(function (Builder $q) use ($words): void {
            foreach ($words as $word) {
                $q->orWhere('content', 'like', '%'.$word.'%');
            }
        })->orderBy('id')->limit(100)->get();
        $documents = [];
        $matches = [];
        foreach ($chunks as $chunk) {
            $source = $chunk->source;
            if (! array_key_exists($source->id, $documents)) {
                $documents[$source->id] = $this->catalog->resolve($source->source_type, $source->source_id);
            }
            $document = $documents[$source->id];
            if (! $document || ! hash_equals($document->checksum(), $source->checksum ?? '')) {
                continue; // Publication, eligibility, and freshness are rechecked at every retrieval.
            }
            $score = count(array_filter($words, fn ($word) => mb_stripos($chunk->content, $word) !== false));
            if ($score > 0) {
                $matches[] = ['score' => $score, 'snippet' => new KnowledgeSnippet($chunk->content, new SourceReference($document->title, $document->type, $document->url))];
            }
        }
        usort($matches, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_column(array_slice($matches, 0, AiLimits::get('retrieved_chunks', 5, 8)), 'snippet');
    }
}
