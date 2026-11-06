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
        $request = new SaveAiConfigurationRequest;
        $data = Validator::make($data, $request->rules(), $request->messages())->validate();

        return DB::transaction(function () use ($actor, $data): AiConfiguration {
            $setting = AiConfiguration::query()->lockForUpdate()->find(1) ?? new AiConfiguration;
            $setting->id = 1;
            $setting->fill(['is_enabled' => $data['is_enabled'], 'model' => $data['model'], 'updated_by' => $actor->id]);
            if (filled($data['api_key'] ?? null)) {
                $setting->api_key = $data['api_key'];
            }
            if ($setting->is_enabled && blank($setting->api_key) && blank(config('ai.api_key'))) {
                throw ValidationException::withMessages(['api_key' => 'Masukkan API key sebelum mengaktifkan AI.']);
            }
            $setting->save();
            app(AuditRecorder::class)->record('AI_CONFIGURATION_CHANGED', $actor, $setting, metadata: ['is_active' => $setting->is_enabled]);

            return $setting;
        });
    }
}
