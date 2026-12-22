<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\DataCiteService;
use App\Services\Repositories\DataCiteRepositories;
use Illuminate\Support\ServiceProvider;
use VincentAuger\DataCiteSdk\DataCite;

class DataCiteServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/datacite.php', 'datacite');

        $this->app->bind(DataCiteService::class);

        $this->app->bind(DataCiteRepositories::class, fn (): DataCiteRepositories => new DataCiteRepositories(new DataCite(
            baseUrl: (string) config('datacite.base_url'),
            mailto: config('datacite.mailto'),
        )));
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void {}
}
