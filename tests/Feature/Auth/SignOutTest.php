<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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

test('SC-23 signing out destroys the signed-in session so its ID cannot be reused', function (): void {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    $signedInSessionId = Str::random(40);
    DB::table('sessions')->insert(['id' => $signedInSessionId, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->actingAs($user)
        ->withCookie(config('session.cookie'), $signedInSessionId)
        ->post(route('logout'));

    expect(DB::table('sessions')->where('id', $signedInSessionId)->exists())->toBeFalse()
        ->and(session()->getId())->not->toBe($signedInSessionId);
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
