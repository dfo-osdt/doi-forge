<?php

use App\Services\Directory\Directory;
use App\Services\Directory\FakeDirectory;
use App\Services\Directory\GraphDirectory;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;

/**
 * Boots a fresh application with APP_ENV set to the given environment, restoring the
 * test environment afterwards.
 */
function bootApplicationAs(string $environment): void
{
    $originalServer = Request::server('APP_ENV') ?? null;
    $originalEnv = Env::get('APP_ENV');
    $originalPutenv = getenv('APP_ENV');

    $_SERVER['APP_ENV'] = $environment;
    $_ENV['APP_ENV'] = $environment;
    putenv("APP_ENV={$environment}");

    try {
        test()->refreshApplication();
    } finally {
        unset($_SERVER['APP_ENV'], $_ENV['APP_ENV']);

        if ($originalServer !== null) {
            $_SERVER['APP_ENV'] = $originalServer;
        }

        if ($originalEnv !== null) {
            $_ENV['APP_ENV'] = $originalEnv;
        }

        putenv($originalPutenv === false ? 'APP_ENV' : "APP_ENV={$originalPutenv}");
    }
}

test('CM-07 local sign-in routes are not registered in production', function (string $environment): void {
    bootApplicationAs($environment);

    $signInAsResponse = $this->post('/local/sign-in-as/1');
    $switchToResponse = $this->post('/local/switch-to/1');

    expect(app()->environment())->toBe($environment)
        ->and(Route::has('local.sign-in-as'))->toBeFalse()
        ->and(Route::has('local.switch-to'))->toBeFalse();
    $signInAsResponse->assertNotFound();
    $switchToResponse->assertNotFound();
})->with(['production', 'staging']);

test('CM-07 the Graph directory, not the fake, is bound in production', function (string $environment): void {
    bootApplicationAs($environment);

    expect(app()->environment())->toBe($environment)
        ->and(resolve(Directory::class))->toBeInstanceOf(GraphDirectory::class);
})->with(['production', 'staging']);

test('the fake directory is bound in the testing environment', function (): void {
    config(['services.microsoft.tenant' => 'tenant', 'services.microsoft.client_id' => 'client', 'services.microsoft.client_secret' => 'secret']);

    expect(resolve(Directory::class))->toBeInstanceOf(FakeDirectory::class);
});

test('local development searches Graph once Entra is configured, and the fake directory otherwise', function (?string $clientSecret, string $directory): void {
    bootApplicationAs('local');
    config(['services.microsoft.tenant' => 'tenant', 'services.microsoft.client_id' => 'client', 'services.microsoft.client_secret' => $clientSecret]);

    expect(resolve(Directory::class))->toBeInstanceOf($directory);
})->with([
    'Entra configured' => ['secret', GraphDirectory::class],
    'Entra not configured' => [null, FakeDirectory::class],
]);

test('local sign-in routes are registered in the testing environment', function (): void {
    expect(Route::has('local.sign-in-as'))->toBeTrue()
        ->and(Route::has('local.switch-to'))->toBeTrue();
});
