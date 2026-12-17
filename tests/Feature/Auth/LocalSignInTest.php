<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

test('the sign-in page lists Users to sign in as', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Administrator']);
    $deactivated = User::factory()->deactivated()->create();

    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): AssertableInertia => $page
        ->component('auth/Login')
        ->has('localSignInUsers', 2)
        ->where('localSignInUsers.0', [
            'id' => $administrator->id,
            'name' => 'Ada Administrator',
            'email' => $administrator->email,
            'active' => true,
            'is_administrator' => true,
        ])
        ->where('localSignInUsers.1.id', $deactivated->id)
        ->where('localSignInUsers.1.active', false));
});

test('SC-23 signing in as a User issues a new session ID', function (): void {
    $user = User::factory()->neverSignedIn()->create();
    $this->startSession();
    $guestSessionId = session()->getId();

    $response = $this
        ->withCookie(config('session.cookie'), $guestSessionId)
        ->post(route('local.sign-in-as', $user));

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($guestSessionId);
});

test('signing in records when the User last signed in', function (): void {
    $this->travelTo('2026-12-17 09:30:00');
    $user = User::factory()->neverSignedIn()->create();

    $this->post(route('local.sign-in-as', $user));

    expect($user->refresh()->last_signed_in_at->toDateTimeString())->toBe('2026-12-17 09:30:00');
});

test('a deactivated User cannot be signed in as', function (): void {
    $user = User::factory()->deactivated()->neverSignedIn()->create();

    $response = $this->from(route('login'))->post(route('local.sign-in-as', $user));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => "You can't sign in to DOI Forge. Contact support."]);
    $this->assertGuest();
    expect($user->refresh()->last_signed_in_at)->toBeNull();
});

test('a signed-in User can switch to another User without signing out', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $response = $this->actingAs($user)->post(route('local.switch-to', $other));

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($other);
});

test('switching to a deactivated User is refused and keeps the current User signed in', function (): void {
    $user = User::factory()->create(['locale' => 'en']);
    $deactivated = User::factory()->deactivated()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('local.switch-to', $deactivated));

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHasErrors(['user' => "You can't sign in to DOI Forge. Contact support."]);
    $this->assertAuthenticatedAs($user);
});

test('guests cannot use switch to', function (): void {
    $other = User::factory()->create();

    $response = $this->post(route('local.switch-to', $other));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
