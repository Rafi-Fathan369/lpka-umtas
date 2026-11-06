<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\Integrations\Ai\DisabledAiProvider;
use App\Integrations\Ai\FakeAiProvider;
use App\Integrations\Ai\OpenAiProvider;
use App\Models\AiConfiguration;
use Illuminate\Contracts\Encryption\DecryptException;

class AiRegistry
{
    public const MODEL_PATTERN = '/^(?:gpt-[a-zA-Z0-9._-]{1,70}|o[1-9][a-zA-Z0-9._-]{0,70})$/D';

    private ?AiConfiguration $configuration;

    public function __construct()
    {
        $this->configuration = AiConfiguration::find(1);
    }

    public function configuredInDashboard(): bool
    {
        return $this->configuration !== null;
    }

    public function requested(): bool
    {
        return $this->configuration !== null ? $this->configuration->is_enabled : (bool) config('ai.enabled');
    }

    public function apiKey(): string
    {
        try {
            $key = $this->configuration !== null ? $this->configuration->api_key : null;
            $key ??= config('ai.api_key');

            return is_string($key) ? trim($key) : '';
        } catch (DecryptException) {
            return '';
        }
    }

    public function model(): ?string
    {
        $model = $this->configuration !== null ? $this->configuration->model : config('ai.model');

        return is_string($model) && preg_match(self::MODEL_PATTERN, $model) ? $model : null;
    }

    public function driver(): string
    {
        $driver = $this->configuration ? 'openai' : config('ai.provider');

        return in_array($driver, ['disabled', 'fake', 'openai'], true) ? $driver : 'unavailable';
    }

    public function enabled(): bool
    {
        return $this->requested() && (($this->driver() === 'fake' && app()->environment('testing'))
            || ($this->driver() === 'openai' && $this->model() !== null && $this->apiKey() !== ''));
    }

    public function provider(): AiProvider
    {
        return ! $this->enabled() ? app(DisabledAiProvider::class) : ($this->driver() === 'fake' ? app(FakeAiProvider::class) : app(OpenAiProvider::class));
    }
}
