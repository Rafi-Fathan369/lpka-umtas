<?php

namespace App\Providers;

use App\Auth\ActiveUserProvider;
use App\Http\Middleware\ConfirmSettingsPassword;
use App\Models\User;
use App\Services\Achievements\AchievementStudentIdentity;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicSiteQuery;
use App\Services\Reporting\ReportAccess;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Verified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Livewire::addPersistentMiddleware([ConfirmSettingsPassword::class]);
        $this->configureDefaults();
        Gate::define('viewSystemReports', fn (User $user): bool => app(ReportAccess::class)->reporting($user));
        RateLimiter::for('report-export', fn (Request $request) => Limit::perMinute(10)->by('reports:'.$request->user()?->id));
        View::composer(['submissions.guest-create', 'submissions.guest-receipt', 'submissions.guest-tracking', 'public.letter-form', 'public.letter-receipt', 'public.letter-tracking', 'public.agendas', 'public.agenda', 'public.home', 'public.greeting', 'public.page', 'public.profile', 'public.ormawas', 'public.ormawa', 'public.division', 'public.services', 'public.service', 'public.faq', 'public.news', 'public.article', 'public.portal', 'public.downloads', 'public.contact', 'public.questionnaires', 'public.questionnaire-form', 'public.questionnaire-receipt'], fn (\Illuminate\View\View $view) => $view->with(app(PublicSiteQuery::class)->navigation()));

        RateLimiter::for('questionnaire-response', function (Request $request): array {
            $actor = $request->user();
            $identity = $actor instanceof User ? 'user:'.$actor->id : 'ip:'.$request->ip();

            return [Limit::perMinute(5)->by('questionnaire-minute:'.$identity), Limit::perHour(60)->by('questionnaire-hour:'.$identity)];
        });

        RateLimiter::for('letter-intake', fn (Request $request) => Limit::perHour(5)->by('letter-intake:'.$request->ip()));
        RateLimiter::for('letter-tracking', fn (Request $request) => [Limit::perMinute(10)->by('letter-track:'.$request->ip()), Limit::perHour(60)->by('letter-track-hour:'.$request->ip())]);
        RateLimiter::for('submission-write', fn (Request $request) => Limit::perMinute(20)->by('submission:'.$request->user()?->id));
        RateLimiter::for('guest-submission', fn (Request $request) => Limit::perHour(5)->by('guest-create:'.$request->ip()));
        RateLimiter::for('guest-tracking', fn (Request $request) => [
            Limit::perMinute(10)->by('guest-track:'.$request->ip()),
            Limit::perHour(60)->by('guest-track-hour:'.$request->ip()),
        ]);
        RateLimiter::for('workflow-decision', fn (Request $request) => Limit::perMinute(30)->by('workflow:'.$request->user()?->id));

        Auth::provider('active-eloquent', fn ($app, array $config) => new ActiveUserProvider($app['hash'], $config['model']));

        // Register Spatie capability checks after the account guard, without a global admin bypass.
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->canAccessApplication()) {
                return false;
            }

            return $user->checkPermissionTo($ability) ?: null;
        });

        Passkeys::authorizeLoginUsing(fn (Request $request, PasskeyUser $user, Passkey $passkey): bool => $user instanceof User && $user->canAccessApplication()
        );

        Event::listen(Login::class, function (Login $event): void {
            Log::notice('LOGIN', ['actor_id' => $event->user->getAuthIdentifier(), 'guard' => $event->guard]);
            if ($event->user instanceof User) {
                app(AuditRecorder::class)->record('LOGIN', $event->user, $event->user);
                app(AchievementStudentIdentity::class)->link($event->user);
            }
        });
        Event::listen(Verified::class, function (Verified $event): void {
            if ($event->user instanceof User) {
                app(AchievementStudentIdentity::class)->link($event->user);
            }
        });
        User::created(fn (User $user) => app(AuditRecorder::class)->record('USER_CREATED', Auth::user() instanceof User ? Auth::user() : null, $user, $user->division_id));
        User::updated(function (User $user): void {
            if ($user->wasChanged(['is_active', 'division_id'])) {
                app(AuditRecorder::class)->record('USER_ACCOUNT_UPDATED', Auth::user() instanceof User ? Auth::user() : null, $user, $user->division_id, ['is_active' => $user->is_active]);
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
