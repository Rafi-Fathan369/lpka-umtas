<?php

use App\Actions\Ai\PreparePublicAiSourcesAction;
use App\Actions\Ai\SaveAiConfigurationAction;
use App\Models\AiConfiguration;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Faq;
use App\Models\KnowledgeSource;
use App\Models\User;
use App\Services\Ai\AiRegistry;
use App\Services\Audit\AuditRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.enabled' => false, 'ai.api_key' => '', 'ai.provider' => 'disabled']);
});

function aiSettingsUser(string $role = 'super_admin'): User
{
    return User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
}

function aiSettingsPayload(array $overrides = []): array
{
    return array_replace(['model' => 'gpt-4.1-mini', 'api_key' => 'sk-test-configuration-secret-123456', 'is_enabled' => true], $overrides);
}

test('admin can configure encrypted AI without exposing or flashing credentials', function () {
    $admin = aiSettingsUser();
    $key = aiSettingsPayload()['api_key'];
    $this->actingAs($admin)->put(route('ai.configuration'), aiSettingsPayload())->assertRedirect(route('ai.management'))->assertSessionHasNoErrors();
    expect(DB::table('ai_configurations')->value('api_key'))->not->toContain($key)
        ->and(AiConfiguration::findOrFail(1)->api_key)->toBe($key)
        ->and(AiConfiguration::findOrFail(1)->toJson())->not->toContain($key)->not->toContain('api_key')
        ->and(AuditLog::where('event', 'AI_CONFIGURATION_CHANGED')->count())->toBe(1)
        ->and(AuditLog::latest('id')->first()->toJson())->not->toContain($key)
        ->and(app(AiRegistry::class)->enabled())->toBeTrue();
    $this->get(route('ai.management'))->assertOk()->assertSee('Hubungkan Asisten LPKA')->assertDontSee($key);
    expect(session()->getOldInput())->toBe([]);
    Http::assertNothingSent();
});

test('empty replacement preserves the stored key while disabling prevents provider calls', function () {
    $admin = aiSettingsUser();
    $action = app(SaveAiConfigurationAction::class);
    $action->execute($admin, aiSettingsPayload());
    $this->actingAs($admin)->put(route('ai.configuration'), aiSettingsPayload(['api_key' => '', 'is_enabled' => false, 'model' => 'gpt-4.1']))->assertSessionHasNoErrors();
    expect(AiConfiguration::count())->toBe(1)->and(app(AiRegistry::class)->enabled())->toBeFalse()
        ->and(app(AiRegistry::class)->apiKey())->toBe(aiSettingsPayload()['api_key']);
    $this->post(route('ai.check'))->assertSessionHasErrors('connection');
    Http::assertNothingSent();
});

test('invalid configuration never places a submitted key into the session or response', function () {
    $key = aiSettingsPayload()['api_key'];
    $this->actingAs(aiSettingsUser())->put(route('ai.configuration'), aiSettingsPayload(['model' => 'invalid model']))
        ->assertRedirect(route('ai.management'))->assertSessionHasErrors('model')->assertSessionMissing('_old_input');
    $this->get(route('ai.management'))->assertDontSee($key);
    expect(AiConfiguration::count())->toBe(0);
    $this->putJson(route('ai.configuration'), aiSettingsPayload(['api_key' => '']))->assertUnprocessable()->assertJsonValidationErrors('api_key')->assertDontSee($key);
    Http::assertNothingSent();
});

test('dashboard configuration overrides environment and invalid ciphertext fails closed', function () {
    config(['ai.enabled' => true, 'ai.api_key' => 'ENVIRONMENT-KEY', 'ai.provider' => 'openai', 'ai.model' => 'gpt-test']);
    $action = app(SaveAiConfigurationAction::class);
    $action->execute(aiSettingsUser(), aiSettingsPayload());
    expect(app(AiRegistry::class)->apiKey())->toBe(aiSettingsPayload()['api_key'])->and(app(AiRegistry::class)->model())->toBe('gpt-4.1-mini');
    DB::table('ai_configurations')->where('id', 1)->update(['api_key' => 'invalid encrypted value']);
    expect(app(AiRegistry::class)->enabled())->toBeFalse()->and(app(AiRegistry::class)->apiKey())->toBe('');
    Http::assertNothingSent();
});

test('non administrators and revoked administrators cannot configure test or prepare AI', function (string $role) {
    $actor = aiSettingsUser($role);
    if ($role === 'super_admin') {
        $actor->revokePermissionTo('manage-settings');
        $actor->roles->each(fn ($assigned) => $assigned->revokePermissionTo('manage-settings'));
    }
    $this->actingAs($actor)->put(route('ai.configuration'), aiSettingsPayload())->assertForbidden();
    $this->post(route('ai.check'))->assertForbidden();
    expect(fn () => app(SaveAiConfigurationAction::class)->execute($actor, aiSettingsPayload()))->toThrow(AuthorizationException::class);
    expect(fn () => app(PreparePublicAiSourcesAction::class)->execute($actor))->toThrow(AuthorizationException::class);
    expect(AiConfiguration::count())->toBe(0);
    Http::assertNothingSent();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka', 'super_admin']);

test('guest requests cannot manage AI configuration or run connection checks', function () {
    $this->put(route('ai.configuration'), aiSettingsPayload())->assertRedirect(route('login'));
    $this->post(route('ai.check'))->assertRedirect(route('login'));
    expect(AiConfiguration::count())->toBe(0);
    Http::assertNothingSent();
});

test('configuration changes roll back if their audit cannot be recorded', function () {
    $admin = aiSettingsUser();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => app(SaveAiConfigurationAction::class)->execute($admin, aiSettingsPayload()))->toThrow(RuntimeException::class);
    expect(AiConfiguration::count())->toBe(0);
    Http::assertNothingSent();
});

test('configuration save can synchronously prepare public sources without external calls or a worker', function () {
    $admin = aiSettingsUser();
    $active = Faq::create(['question' => 'Bagaimana mengirim revisi?', 'answer' => 'Buka pengajuan dan unggah revisi.', 'is_active' => true]);
    $withdrawn = Faq::create(['question' => 'Sumber ditarik', 'answer' => 'Tidak digunakan', 'is_active' => true]);
    Faq::create(['question' => 'Sumber tidak publik', 'answer' => 'RAHASIA', 'is_active' => false]);
    KnowledgeSource::create(['source_type' => 'faq', 'source_id' => $withdrawn->id, 'title' => 'Ditarik', 'visibility' => 'PUBLIC', 'is_active' => false]);
    $this->actingAs($admin)->put(route('ai.configuration'), aiSettingsPayload(['prepare_sources' => true]))->assertSessionHasNoErrors();
    $source = KnowledgeSource::where('source_id', $active->id)->where('source_type', 'faq')->firstOrFail();
    expect($source->index_status)->toBe('INDEXED')->and($source->chunks()->count())->toBe(1)
        ->and(KnowledgeSource::where('source_id', $withdrawn->id)->first()->is_active)->toBeFalse()
        ->and(KnowledgeSource::count())->toBe(2);
    app(PreparePublicAiSourcesAction::class)->execute($admin);
    expect(KnowledgeSource::count())->toBe(2)->and($source->chunks()->count())->toBe(1);
    Http::assertNothingSent();
});

test('saved credentials are used only on explicit connection checks with store disabled', function () {
    $admin = aiSettingsUser();
    $this->actingAs($admin)->put(route('ai.configuration'), aiSettingsPayload())->assertSessionHasNoErrors();
    Http::assertNothingSent();
    Http::fake(['https://api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['answer' => 'Koneksi tersedia.', 'source_indices' => [0], 'suggestions' => []])]]]]])]);
    $this->post(route('ai.check'))->assertSessionHasNoErrors()->assertSessionHas('status');
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer '.aiSettingsPayload()['api_key']) && $request['model'] === 'gpt-4.1-mini' && $request['store'] === false);
    $this->get(route('ai.management'))->assertDontSee(aiSettingsPayload()['api_key']);
});

test('connection errors do not echo provider details or keys', function () {
    $admin = aiSettingsUser();
    app(SaveAiConfigurationAction::class)->execute($admin, aiSettingsPayload());
    Http::fake(['https://api.openai.com/v1/responses' => Http::response(['error' => ['message' => 'PRIVATE '.aiSettingsPayload()['api_key']]], 401)]);
    $this->actingAs($admin)->post(route('ai.check'))->assertSessionHasErrors('connection');
    $this->get(route('ai.management'))->assertDontSee('PRIVATE')->assertDontSee(aiSettingsPayload()['api_key']);
});
