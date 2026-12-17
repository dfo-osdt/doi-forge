<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

test('SC-23 signing out invalidates the session and regenerates the CSRF token', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['probe' => 'kept until sign-out']);
    $csrfToken = session()->token();

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('signed-out'));
    $this->assertGuest();
    $response->assertSessionMissing('probe');
    expect(session()->token())->not->toBe($csrfToken);
});

test('AC-12 the sign-out page confirms the session ended', function (): void {
    $response = $this->get(route('signed-out'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): AssertableInertia => $page->component('auth/SignedOut'));
});

test('AC-12 the sign-out page says the session ended because of inactivity after an idle sign-out', function (): void {
    $this->actingAs(User::factory()->create());

    $response = $this->followingRedirects()->post(route('logout'), ['idle' => true]);

    $response->assertInertia(fn (Assert $page): AssertableInertia => $page
        ->component('auth/SignedOut')
        ->hasFlash('idleSignOut', true));
});

test('the sign-out page gives no inactivity reason after a chosen sign-out', function (): void {
    $this->actingAs(User::factory()->create());

    $response = $this->followingRedirects()->post(route('logout'));

    $response->assertInertia(fn (Assert $page): AssertableInertia => $page
        ->component('auth/SignedOut')
        ->missingFlash('idleSignOut'));
});

test('AC-12 an idle sign-out ends the DOI Forge session only, without calling or redirecting to Entra', function (): void {
    Http::preventStrayRequests();
    $this->actingAs(User::factory()->create());

    $response = $this->post(route('logout'), ['idle' => true]);

    $response->assertRedirect(route('signed-out'));
    $this->assertGuest();
});
