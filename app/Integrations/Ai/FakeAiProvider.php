<?php

namespace App\Integrations\Ai;

use App\Contracts\Ai\AiProvider;
use App\DTOs\Ai\AiGeneration;
use App\DTOs\Ai\AiRequest;

class FakeAiProvider implements AiProvider
{
    /** @var list<AiRequest> */
    public array $requests = [];

    public ?AiGeneration $result = null;

    public bool $fail = false;

    public function generate(#[\SensitiveParameter] AiRequest $request): AiGeneration
    {
        $this->requests[] = $request;
        if ($this->fail) {
            throw new \RuntimeException('PRIVATE PROVIDER FAILURE');
        }

        return $this->result ?? new AiGeneration('Ringkasan bantuan: '.mb_substr($request->sources[0]->content ?? '', 0, 300), array_keys($request->sources),
            $request->feature === 'document_check' ? ['Disarankan ditinjau: cocokkan isi dokumen dengan persyaratan layanan.'] : [], 50, 50);
    }
}
