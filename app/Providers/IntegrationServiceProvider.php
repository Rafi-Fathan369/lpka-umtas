<?php

namespace App\Providers;

use App\Contracts\Integrations\AlumniInformationProvider;
use App\Contracts\Integrations\CampusSsoProvider;
use App\Contracts\Integrations\MessagingProvider;
use App\Contracts\Integrations\StudentInformationProvider;
use App\Integrations\Fakes\FakeAlumniInformationProvider;
use App\Integrations\Fakes\FakeCampusSsoProvider;
use App\Integrations\Fakes\FakeMessagingProvider;
use App\Integrations\Fakes\FakeStudentInformationProvider;
use App\Models\User;
use App\Services\Integrations\IntegrationAccess;
use App\Services\Integrations\IntegrationRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ([FakeStudentInformationProvider::class, FakeAlumniInformationProvider::class, FakeCampusSsoProvider::class, FakeMessagingProvider::class] as $fake) {
            $this->app->singleton($fake);
        }
        $this->app->bind(StudentInformationProvider::class, fn () => app(IntegrationRegistry::class)->student());
        $this->app->bind(AlumniInformationProvider::class, fn () => app(IntegrationRegistry::class)->alumni());
        $this->app->bind(CampusSsoProvider::class, fn () => app(IntegrationRegistry::class)->sso());
        $this->app->bind(MessagingProvider::class, fn () => app(IntegrationRegistry::class)->messaging());
    }

    public function boot(): void
    {
        Gate::define('manageIntegrations', fn (User $user): bool => app(IntegrationAccess::class)->administer($user));
        Gate::define('mapExternalIdentities', fn (User $user): bool => app(IntegrationAccess::class)->mapIdentities($user));
        RateLimiter::for('integration-sync', fn (Request $request) => Limit::perMinute(5)->by('integration-sync:'.$request->user()?->id));
    }
}
