<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\Integrations\Ai\DisabledAiProvider;
use App\Integrations\Ai\FakeAiProvider;
use App\Integrations\Ai\OpenAiProvider;

class AiRegistry
{
    public function model(): ?string
    {
        $model = config('ai.model');

        return is_string($model) && preg_match('/^(?:gpt-[a-zA-Z0-9._-]{1,70}|o[1-9][a-zA-Z0-9._-]{0,70})$/D', $model) ? $model : null;
    }

    public function driver(): string
    {
        $driver = config('ai.provider');

        return in_array($driver, ['disabled', 'fake', 'openai'], true) ? $driver : 'unavailable';
    }

    public function enabled(): bool
    {
        return (bool) config('ai.enabled') && (($this->driver() === 'fake' && app()->environment('testing'))
            || ($this->driver() === 'openai' && $this->model() !== null && is_string(config('ai.api_key')) && trim(config('ai.api_key')) !== ''));
    }

    public function provider(): AiProvider
    {
        return ! $this->enabled() ? app(DisabledAiProvider::class) : ($this->driver() === 'fake' ? app(FakeAiProvider::class) : app(OpenAiProvider::class));
    }
}
