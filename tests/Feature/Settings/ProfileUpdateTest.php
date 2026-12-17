<?php

use App\Enums\SupportedLocale;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

test('profile page is displayed', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): AssertableInertia => $page->component('settings/Profile'));
});

test('the language can be updated', function (): void {
    $user = User::factory()->create(['locale' => 'en']);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), ['locale' => 'fr']);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('locale', 'fr');
    expect($user->refresh()->locale)->toBe(SupportedLocale::Fr);
});

test('name and email cannot be changed from the profile', function (): void {
    $user = User::factory()->create([
        'first_name' => 'Original',
        'last_name' => 'Name',
        'email' => 'original@example.com',
        'locale' => 'en',
    ]);

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'locale' => 'fr',
            'first_name' => 'Changed',
            'last_name' => 'Changed',
            'email' => 'changed@example.com',
        ]);

    $user->refresh();
    expect($user->first_name)->toBe('Original')
        ->and($user->last_name)->toBe('Name')
        ->and($user->email)->toBe('original@example.com');
});

test('an unsupported language is rejected', function (): void {
    $user = User::factory()->create(['locale' => 'en']);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), ['locale' => 'de']);

    $response->assertSessionHasErrors(['locale' => 'The selected locale is invalid.']);
    expect($user->refresh()->locale)->toBe(SupportedLocale::En);
});
