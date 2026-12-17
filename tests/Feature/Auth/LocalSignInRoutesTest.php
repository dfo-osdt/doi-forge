<?php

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

test('local sign-in routes are registered in the testing environment', function (): void {
    expect(Route::has('local.sign-in-as'))->toBeTrue()
        ->and(Route::has('local.switch-to'))->toBeTrue();
});
