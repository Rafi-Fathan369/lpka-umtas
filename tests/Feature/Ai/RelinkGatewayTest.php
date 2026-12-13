<?php

use App\Actions\Ai\SaveAiConfigurationAction;
use App\Models\AiConfiguration;
use App\Models\User;
use App\Services\Ai\AiRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.enabled' => false, 'ai.provider' => 'disabled', 'ai.api_key' => '']);
    $this->admin = User::factory()->create()->assignRole('super_admin');
});

function relinkSettings(array $overrides = []): array
{
    return array_replace(['provider' => 'relink', 'model' => 'auto', 'is_enabled' => true, 'api_key' => 'sk-test-relink-not-a-real-key-1234'], $overrides);
}

function relinkReply(): array
{
    return ['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => json_encode(['answer' => 'Koneksi bantuan AI tersedia.', 'source_indices' => [0], 'suggestions' => []])]]], 'usage' => ['prompt_tokens' => 31, 'completion_tokens' => 18]];
}

test('relink settings retain encrypted credentials and show the selected provider without the key', function () {
    $this->actingAs($this->admin)->put(route('ai.configuration'), relinkSettings())->assertRedirect(route('ai.management'))->assertSessionHasNoErrors();
    expect(app(AiRegistry::class)->driver())->toBe('relink')->and(app(AiRegistry::class)->model())->toBe('auto')
        ->and(app(AiRegistry::class)->enabled())->toBeTrue()
        ->and(DB::table('ai_configurations')->value('api_key'))->not->toContain(relinkSettings()['api_key']);
    $this->get(route('ai.management'))->assertOk()->assertSee('Relink Gateway')->assertSee('value="relink" selected', false)->assertDontSee(relinkSettings()['api_key']);
    Http::assertNothingSent();
});

test('relink uses the fixed authenticated chat endpoint and validates JSON with application citations', function () {
    app(SaveAiConfigurationAction::class)->execute($this->admin, relinkSettings());
    Http::fake(['https://api.relink-gateway.biz.id/v1/chat/completions' => Http::response(relinkReply())]);
    $this->actingAs($this->admin)->post(route('ai.check'))->assertSessionHasNoErrors()->assertSessionHas('status');
    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        expect($request['messages'][1]['content'])->not->toContain(relinkSettings()['api_key'])->not->toContain('/dashboard/');

        return $request->url() === 'https://api.relink-gateway.biz.id/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer '.relinkSettings()['api_key'])
            && $request['model'] === 'auto' && $request['stream'] === false && $request['store'] === false
            && $request['max_tokens'] === 800 && $request['response_format']['type'] === 'json_object'
            && ! isset($request['tools']);
    });
});

test('relink rejects incomplete refused malformed tool and ungrounded responses without leaking provider output', function (string $variant) {
    app(SaveAiConfigurationAction::class)->execute($this->admin, relinkSettings());
    $body = relinkReply();
    match ($variant) {
        'incomplete' => $body['choices'][0]['finish_reason'] = 'length',
        'refusal' => $body['choices'][0]['message']['refusal'] = 'PRIVATE PROVIDER OUTPUT',
        'tool' => $body['choices'][0]['message']['tool_calls'] = [['function' => ['name' => 'read_private']]],
        'invalid_json' => $body['choices'][0]['message']['content'] = 'PRIVATE PROVIDER OUTPUT',
        'wrong_type' => $body['choices'][0]['message']['content'] = json_encode(['answer' => 'PRIVATE PROVIDER OUTPUT', 'source_indices' => ['0'], 'suggestions' => []]),
        'missing_reference' => $body['choices'][0]['message']['content'] = json_encode(['answer' => 'PRIVATE PROVIDER OUTPUT', 'source_indices' => [], 'suggestions' => []]),
        'bad_reference' => $body['choices'][0]['message']['content'] = json_encode(['answer' => 'PRIVATE PROVIDER OUTPUT', 'source_indices' => [999], 'suggestions' => []]),
        'error', 'redirect' => $body = ['error' => ['message' => 'PRIVATE PROVIDER OUTPUT '.relinkSettings()['api_key']]],
    };
    Http::fake(['https://api.relink-gateway.biz.id/v1/chat/completions' => Http::response($body, match ($variant) {
        'error' => 401, 'redirect' => 302, default => 200
    }, $variant === 'redirect' ? ['Location' => 'https://untrusted.example'] : [])]);
    $this->actingAs($this->admin)->post(route('ai.check'))->assertSessionHasErrors('connection')->assertDontSee('PRIVATE PROVIDER OUTPUT');
    $this->get(route('ai.management'))->assertDontSee('PRIVATE PROVIDER OUTPUT')->assertDontSee(relinkSettings()['api_key']);
    Http::assertSentCount(1);
})->with(['incomplete', 'refusal', 'tool', 'invalid_json', 'wrong_type', 'missing_reference', 'bad_reference', 'error', 'redirect']);

test('changing providers requires a fresh credential and cannot send the OpenAI environment key to the gateway', function () {
    config(['ai.provider' => 'openai', 'ai.api_key' => 'ENVIRONMENT-OPENAI-KEY']);
    expect(fn () => app(SaveAiConfigurationAction::class)->execute($this->admin, relinkSettings(['api_key' => ''])))->toThrow(ValidationException::class);
    expect(AiConfiguration::count())->toBe(0);
    app(SaveAiConfigurationAction::class)->execute($this->admin, relinkSettings());
    $this->actingAs($this->admin)->put(route('ai.configuration'), relinkSettings(['provider' => 'openai', 'model' => 'gpt-test', 'api_key' => '']))->assertSessionHasErrors('api_key')->assertSessionMissing('_old_input.api_key');
    expect(app(AiRegistry::class)->driver())->toBe('relink');
    DB::table('ai_configurations')->where('id', 1)->update(['api_key' => null]);
    expect(app(AiRegistry::class)->apiKey())->toBe('')->and(app(AiRegistry::class)->enabled())->toBeFalse();
    Http::assertNothingSent();
});

test('gateway endpoints are not configurable through incoming payloads and unknown providers fail closed', function () {
    $this->actingAs($this->admin)->putJson(route('ai.configuration'), relinkSettings(['base_url' => 'http://127.0.0.1/private']))->assertUnprocessable()->assertJsonValidationErrors('base_url');
    $this->putJson(route('ai.configuration'), relinkSettings(['provider' => 'unknown']))->assertUnprocessable()->assertJsonValidationErrors('provider');
    app(SaveAiConfigurationAction::class)->execute($this->admin, relinkSettings());
    DB::table('ai_configurations')->where('id', 1)->update(['provider' => 'unknown']);
    expect(app(AiRegistry::class)->enabled())->toBeFalse();
    Http::assertNothingSent();
});

test('gateway configuration and connection checks remain limited to the existing admin permission', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->putJson(route('ai.configuration'), relinkSettings())->assertForbidden();
    $this->post(route('ai.check'))->assertForbidden();
    expect(fn () => app(SaveAiConfigurationAction::class)->execute($student, relinkSettings()))->toThrow(AuthorizationException::class);
    Http::assertNothingSent();
});

test('disabling and re-enabling the same gateway preserves its key and the migration defaults to OpenAI', function () {
    $configuration = AiConfiguration::create(['id' => 1, 'is_enabled' => false, 'model' => 'gpt-test']);
    expect($configuration->refresh()->provider)->toBe('openai');
    app(SaveAiConfigurationAction::class)->execute($this->admin, relinkSettings());
    $this->actingAs($this->admin)->put(route('ai.configuration'), relinkSettings(['is_enabled' => false, 'api_key' => '']))->assertSessionHasNoErrors();
    expect(app(AiRegistry::class)->enabled())->toBeFalse()->and(app(AiRegistry::class)->apiKey())->toBe(relinkSettings()['api_key']);
    $this->put(route('ai.configuration'), relinkSettings(['api_key' => '']))->assertSessionHasNoErrors();
    expect(app(AiRegistry::class)->enabled())->toBeTrue();
    Http::assertNothingSent();
});
