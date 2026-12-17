<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the signed-in User is shared with only their id, name, email and locale', function (): void {
    $user = User::factory()->administrator()->create([
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'email' => 'ada@example.com',
        'locale' => 'fr',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page): \Inertia\Testing\AssertableInertia => $page
        ->has('auth.user', fn (Assert $sharedUser): \Inertia\Testing\AssertableInertia => $sharedUser
            ->where('id', $user->id)
            ->where('first_name', 'Ada')
            ->where('last_name', 'Lovelace')
            ->where('email', 'ada@example.com')
            ->where('locale', 'fr')
        )
    );
});

test('a guest has no signed-in User', function (): void {
    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page): \Inertia\Testing\AssertableInertia => $page->where('auth.user', null));
});
