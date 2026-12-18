<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Directory\Directory;
use App\Services\Directory\FakeDirectory;
use App\Services\Directory\Graph\GraphConnector;
use App\Services\Directory\GraphDirectory;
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
        $this->registerDirectory();
    }

    /**
     * The fake directory only in `testing`, and in `local` unless the Entra variables
     * are set; Graph everywhere else, so no deployed environment can search fake people.
     */
    protected function registerDirectory(): void
    {
        $this->app->bind(Directory::class, fn (): Directory => $this->usesFakeDirectory()
            ? new FakeDirectory
            : new GraphDirectory(new GraphConnector(
                tenantId: (string) config('services.microsoft.tenant'),
                clientId: (string) config('services.microsoft.client_id'),
                clientSecret: (string) config('services.microsoft.client_secret'),
            )));
    }

    /**
     * Local development searches the real directory once it is connected to a
     * development app registration, the same variables that make Entra sign-in work.
     */
    protected function usesFakeDirectory(): bool
    {
        if ($this->app->environment('testing')) {
            return true;
        }

        $hasEntraCredentials = array_all(
            ['tenant', 'client_id', 'client_secret'],
            fn (string $key): bool => filled(config("services.microsoft.{$key}")),
        );

        return $this->app->environment('local') && ! $hasEntraCredentials;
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
     * grants nothing else: Administrator has no approving rights, so there is
     * no Gate::before for Administrators.
     */
    protected function configureAdministration(): void
    {
        Gate::define('administer', fn (User $user): bool => $user->is_administrator);
    }

    /**
     * Register the Socialite `microsoft` driver and rate limit the sign-in routes, so they
     * can't be hammered. Password lockout itself is Entra's job.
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
