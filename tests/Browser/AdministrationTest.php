<?php

declare(strict_types=1);

use App\Models\User;

test('an Administrator finds a User and makes them an Administrator', function (): void {
    $administrator = User::factory()->administrator()->create(['locale' => 'en']);
    $grace = User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    User::factory()->create(['first_name' => 'Alan', 'last_name' => 'Turing']);
    $this->actingAs($administrator);

    $page = visit(route('dashboard'));

    $page->click('Administration')
        ->assertSee('Alan Turing')
        ->fill('search', 'hopper')
        ->click('[data-test="search-users"]')
        ->assertDontSee('Alan Turing')
        ->click('Grace Hopper')
        ->click('[data-test="grant-administrator"]')
        ->assertPresent('[data-test="remove-administrator"]')
        ->assertNoJavaScriptErrors();

    expect($grace->refresh()->is_administrator)->toBeTrue();
});

test('a User who is not an Administrator has no Administration entry', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'en']));

    $page = visit(route('dashboard'));

    $page->assertSee('Dashboard')
        ->assertDontSee('Administration')
        ->assertNoJavaScriptErrors();
});
