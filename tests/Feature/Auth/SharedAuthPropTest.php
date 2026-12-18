<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

test('the signed-in User is shared with only their id, name, email, locale and Administrator flag', function (): void {
    $user = User::factory()->administrator()->create([
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'email' => 'ada@example.com',
        'locale' => 'fr',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page): AssertableInertia => $page
        ->has('auth.user', fn (Assert $sharedUser): AssertableInertia => $sharedUser
            ->where('id', $user->id)
            ->where('first_name', 'Ada')
            ->where('last_name', 'Lovelace')
            ->where('email', 'ada@example.com')
            ->where('locale', 'fr')
            ->where('is_administrator', true)
        )
    );
});

test('a guest has no signed-in User', function (): void {
    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page): AssertableInertia => $page->where('auth.user', null));
});

test('AC-12 the signed-in User gets the configured idle and warning times in seconds', function (): void {
    config(['session.idle_minutes' => 30, 'session.idle_warning_minutes' => 0.5]);

    $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page): AssertableInertia => $page
        ->where('idleSignOut', ['idle_seconds' => 1800, 'warning_seconds' => 30]));
});

test('a guest gets no idle sign-out times', function (): void {
    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page): AssertableInertia => $page->where('idleSignOut', null));
});
