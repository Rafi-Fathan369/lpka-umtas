<?php

namespace App\Providers;

use App\Contracts\Ai\AiProvider;
use App\Contracts\Ai\EmbeddingProvider;
use App\Contracts\Ai\KnowledgeRetriever;
use App\Integrations\Ai\DisabledAiProvider;
use App\Integrations\Ai\FakeAiProvider;
use App\Integrations\Ai\FakeEmbeddingProvider;
use App\Models\User;
use App\Services\Ai\AiRegistry;
use App\Services\Ai\KnowledgeSearch;
use App\Services\Integrations\IntegrationAccess;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FakeAiProvider::class);
        $this->app->bind(KnowledgeRetriever::class, KnowledgeSearch::class);
        $this->app->bind(AiProvider::class, fn ($app) => $app->make(AiRegistry::class)->provider());
        $this->app->bind(EmbeddingProvider::class, fn ($app) => config('ai.enabled') && $app->environment('testing') && config('ai.embedding_provider') === 'fake'
            ? $app->make(FakeEmbeddingProvider::class) : $app->make(DisabledAiProvider::class));
    }

    public function boot(): void
    {
        Gate::define('useAi', fn (User $user) => $user->canAccessApplication() && $user->hasVerifiedEmail() && $user->hasAnyRole(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']));
        Gate::define('manageAi', fn (User $user) => app(IntegrationAccess::class)->administer($user));
        foreach (['ai-public' => 5, 'ai-assistant' => 10, 'ai-document' => 3, 'ai-report' => 5, 'ai-management' => 5] as $name => $requests) {
            RateLimiter::for($name, function (Request $request) use ($requests) {
                $actor = $request->user();
                $key = $actor instanceof User ? (string) $actor->id : hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

                return Limit::perMinute($requests)->by($key)->response(fn () => response('Batas permintaan bantuan AI tercapai. Silakan coba kembali nanti.', 429, ['Cache-Control' => 'private, no-store']));
            });
        }
    }
}
