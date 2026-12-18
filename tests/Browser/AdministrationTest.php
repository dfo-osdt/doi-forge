<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\Directory\Graph\SearchUsersRequest;
use Saloon\Http\Faking\MockResponse;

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

test('an Administrator adds a colleague from the directory', function (): void {
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));
    User::factory()->create(['auth_provider_id' => '00000000-0000-4000-8000-000000000102', 'first_name' => 'Nathan', 'last_name' => 'Newcomer']);

    $page = visit(route('administration.users.index'));

    $page->fill('directory-search', 'ne')
        ->click('[data-test="search-directory"]')
        ->assertSee('The search field must be at least 3 characters.')
        ->fill('directory-search', 'newcomer')
        ->click('[data-test="search-directory"]')
        ->assertSee('Nadia Newcomer')
        ->assertSee('Research Technician')
        ->assertSee('Already a User')
        ->click('[data-test="add-person"]')
        ->assertSee('Added from the directory')
        ->assertNoJavaScriptErrors();

    expect(User::query()->where('auth_provider_id', '00000000-0000-4000-8000-000000000101')->exists())->toBeTrue();
});

test('a directory search shows a message when Graph fails', function (): void {
    fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make('', 503)]);
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));

    $page = visit(route('administration.users.index'));

    $page->fill('directory-search', 'newcomer')
        ->click('[data-test="search-directory"]')
        ->assertSee("The directory can't be searched right now. Try again later.")
        ->assertSee('Users')
        ->assertNoJavaScriptErrors();
});

test('a User who is not an Administrator has no Administration entry', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'en']));

    $page = visit(route('dashboard'));

    $page->assertSee('Dashboard')
        ->assertDontSee('Administration')
        ->assertNoJavaScriptErrors();
});
