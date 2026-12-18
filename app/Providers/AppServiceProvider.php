<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\MicrosoftExtendSocialite;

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
        $this->configureDefaults();
        $this->configureSignIn();
        $this->configureAdministration();
    }

    /**
     * Administrators reach the Administration section and its monitoring tools. The gate
     * grants nothing else: Administrator has no approving rights (AC-05), so there is
     * no Gate::before for Administrators.
     */
    protected function configureAdministration(): void
    {
        Gate::define('administer', fn (User $user): bool => $user->is_administrator);
    }

    /**
     * Register the Socialite `microsoft` driver and rate limit the sign-in routes (AC-07).
     * Before sign-in the IP address is the only key, and staff behind one
     * institutional exit address share it, so the limit leaves room for them.
     * Password guessing is limited inside Entra.
     */
    protected function configureSignIn(): void
    {
        Event::listen(SocialiteWasCalled::class, [MicrosoftExtendSocialite::class, 'handle']);

        RateLimiter::for('sign-in', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));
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
    }
}
