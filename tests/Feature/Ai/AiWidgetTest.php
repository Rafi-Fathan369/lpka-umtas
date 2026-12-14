<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

test('public pages expose one lazy floating assistant without embedding question forms', function (string $route) {
    $response = $this->get(route($route))->assertOk()->assertSee('data-ai-widget', false)->assertSee('Tanya LPKA');
    expect(substr_count($response->getContent(), 'data-ai-widget'))->toBe(1);
    $response->assertDontSee('data-ai-form', false);
    Http::assertNothingSent();
})->with(['home', 'public.services', 'public.faq', 'public.contact']);

test('assistant fragment is private and contains the existing protected question form only', function () {
    $this->get(route('ai.panel'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('data-ai-form', false)->assertSee('name="_token"', false)->assertSee(route('ai.public.answer'))->assertDontSee('data-ai-widget', false)->assertDontSee('API key OpenAI');
    Http::assertNothingSent();
});

test('the legacy assistant URL auto opens the widget and retains a no JavaScript fallback', function () {
    $this->get(route('ai.public'))->assertOk()->assertSee('data-auto-open', false)->assertSee('<noscript>', false)->assertSee('data-ai-form', false);
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('ai.assistant'))->assertOk()->assertSee('data-ai-form', false)->assertDontSee('data-ai-widget', false);
    Http::assertNothingSent();
});
