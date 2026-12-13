<?php

namespace App\Actions\Ai;

use App\Http\Requests\Ai\SaveAiConfigurationRequest;
use App\Models\AiConfiguration;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveAiConfigurationAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, #[\SensitiveParameter] array $data): AiConfiguration
    {
        Gate::forUser($actor)->authorize('manageAi');
        $request = new SaveAiConfigurationRequest($data);
        $data = Validator::make($data, $request->rules(), $request->messages())->validate();

        return DB::transaction(function () use ($actor, $data): AiConfiguration {
            $setting = AiConfiguration::query()->lockForUpdate()->find(1) ?? new AiConfiguration;
            $provider = $data['provider'] ?? $setting->provider ?? 'openai';
            $previousProvider = $setting->exists ? $setting->provider : (config('ai.provider') === 'relink' ? 'relink' : 'openai');
            if ($provider !== $previousProvider) {
                // Never forward a previous provider's credentials to another host.
                $setting->api_key = null;
                if ($data['is_enabled'] && blank($data['api_key'] ?? null)) {
                    throw ValidationException::withMessages(['api_key' => 'Masukkan API key baru ketika mengganti provider.']);
                }
            }
            $setting->id = 1;
            $setting->fill(['is_enabled' => $data['is_enabled'], 'provider' => $provider, 'model' => $data['model'], 'updated_by' => $actor->id]);
            if (filled($data['api_key'] ?? null)) {
                $setting->api_key = $data['api_key'];
            }
            $environmentKey = $provider === $previousProvider && ($provider === 'openai' || config('ai.provider') === $provider) ? config('ai.api_key') : null;
            if ($setting->is_enabled && blank($setting->api_key) && blank($environmentKey)) {
                throw ValidationException::withMessages(['api_key' => 'Masukkan API key sebelum mengaktifkan AI.']);
            }
            $setting->save();
            app(AuditRecorder::class)->record('AI_CONFIGURATION_CHANGED', $actor, $setting, metadata: ['is_active' => $setting->is_enabled]);

            return $setting;
        });
    }
}
