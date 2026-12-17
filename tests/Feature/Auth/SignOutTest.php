<?php

use App\Models\User;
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
