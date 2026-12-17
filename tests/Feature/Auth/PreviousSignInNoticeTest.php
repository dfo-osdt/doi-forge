<?php

use App\Models\SignInEvent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    configureEntraTenant();
});

test('AC-09 shows the previous sign-in after signing in', function (string $signInRoute): void {
    $user = User::factory()->create(['auth_provider_id' => fakeEntraUser()->getId()]);
    SignInEvent::factory()->for($user)->create(['created_at' => '2026-12-01 08:00:00']);
    SignInEvent::factory()->for($user)->create(['created_at' => '2026-12-10 14:05:00']);
    SignInEvent::factory()->for($user)->signOut()->create(['created_at' => '2026-12-10 15:00:00']);
    SignInEvent::factory()->for($user)->refused()->create(['created_at' => '2026-12-12 07:45:00']);
    SignInEvent::factory()->create(['created_at' => '2026-12-16 11:00:00']);
    $this->travelTo('2026-12-17 09:30:00');

    $response = $this->followingRedirects()->{$signInRoute === 'entra.callback' ? 'get' : 'post'}(route($signInRoute, $user));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('Dashboard')
        ->hasFlash('previousSignInAt', '2026-12-10T14:05:00+00:00'));
})->with([
    'Entra' => ['entra.callback'],
    'local sign-in as' => ['local.sign-in-as'],
]);

test('a first sign-in shows no previous sign-in', function (): void {
    fakeEntraUser();

    $response = $this->followingRedirects()->get(route('entra.callback'));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('Dashboard')
        ->missingFlash('previousSignInAt'));
});
