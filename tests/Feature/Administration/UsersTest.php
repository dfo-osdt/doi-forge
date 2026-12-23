<?php

use App\Enums\SignInRefusalReason;
use App\Models\SignInEvent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an Administrator sees the Users index with name and email', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com']);
    $user = User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace@example.com']);

    $response = $this->actingAs($administrator)->get(route('administration.users.index'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/Users')
        ->has('users.data', 2)
        ->where('users.data.0.id', $administrator->id)
        ->where('users.data.0.name', 'Ada Lovelace')
        ->where('users.data.0.email', 'ada@example.com')
        ->where('users.data.1.id', $user->id)
        ->where('users.data.1.name', 'Grace Hopper')
        ->where('users.data.1.email', 'grace@example.com'));
});

test('the Users index finds Users by name or email', function (string $search): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com']);
    $grace = User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'g.hopper@example.org']);

    $response = $this->actingAs($administrator)->get(route('administration.users.index', ['search' => $search]));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('users.data', 1)
        ->where('users.data.0.id', $grace->id)
        ->where('filters.search', $search));
})->with([
    'first name' => ['grace'],
    'last name' => ['HOPPER'],
    'full name' => ['Grace Hop'],
    'email' => ['g.hopper@'],
]);

test('the Users index shows 20 Users a page', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Aardvark']);
    User::factory()->count(20)->create(['first_name' => 'Zed']);

    $response = $this->actingAs($administrator)->get(route('administration.users.index', ['page' => 2]));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('users.data', 1)
        ->where('users.meta.total', 21));
});

test('the Administration section redirects to the Users index', function (): void {
    $response = $this->actingAs(User::factory()->administrator()->create())->get(route('administration'));

    $response->assertRedirect(route('administration.users.index'));
});

test('an Administrator sees a User\'s page with their directory details', function (): void {
    $administrator = User::factory()->administrator()->create();
    $this->travelTo('2026-06-01 10:00:00');
    $user = User::factory()->deactivated()->create([
        'first_name' => 'Grace',
        'last_name' => 'Hopper',
        'email' => 'grace@example.com',
        'auth_provider_id' => '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a',
        'locale' => 'fr',
        'last_signed_in_at' => '2026-12-10 14:05:00',
    ]);
    $this->travelBack();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/User')
        ->where('user', [
            'id' => $user->id,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'auth_provider' => 'entra',
            'auth_provider_id' => '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a',
            'locale' => 'fr',
            'is_administrator' => false,
            'active' => false,
            'last_signed_in_at' => '2026-12-10T14:05:00+00:00',
            'created_at' => '2026-06-01T10:00:00+00:00',
        ]));
});

test('a User who has never signed in has no last sign-in', function (): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->neverSignedIn()->create();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertInertia(fn (Assert $page): Assert => $page->where('user.last_signed_in_at', null));
});

test('the User page shows the User\'s sign-in history with refusal reasons', function (): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create();
    SignInEvent::factory()->for($user)->create(['created_at' => '2026-12-10 14:05:00']);
    SignInEvent::factory()->for($user)->refused()->create(['reason' => SignInRefusalReason::DeactivatedUser, 'created_at' => '2026-12-11 08:00:00']);
    SignInEvent::factory()->for($administrator)->create();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('signIns.data', 2)
        ->where('signIns.data.0.outcome', 'refused')
        ->where('signIns.data.0.reason', 'deactivated_user')
        ->where('signIns.data.1.event', 'sign_in')
        ->where('signIns.data.1.reason', null));
});

test('the User page shows 20 sign-ins a page', function (): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create();
    SignInEvent::factory()->for($user)->count(21)->create();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', ['user' => $user, 'page' => 2]));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('signIns.data', 1)
        ->where('signIns.meta.total', 21));
});

test('the User page shows the changes made to the User\'s account and who made them', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $user = User::factory()->create(['email' => 'grace@example.com']);
    $otherUser = User::factory()->create();
    $this->travelTo('2026-12-01 09:00:00');
    $this->artisan('users:make-administrator', ['email' => 'grace@example.com']);
    $this->travelTo('2026-12-02 09:00:00');
    $this->actingAs($administrator)->delete(route('administration.users.administrator.destroy', $user));
    $this->actingAs($administrator)->post(route('administration.users.deactivation.store', $otherUser));
    $this->travelBack();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('accountChanges', [
            ['event' => 'administrator_removed', 'role' => null, 'datacite_repository_id' => null, 'causer_name' => 'Ada Lovelace', 'created_at' => '2026-12-02T09:00:00+00:00'],
            ['event' => 'administrator_granted', 'role' => null, 'datacite_repository_id' => null, 'causer_name' => null, 'created_at' => '2026-12-01T09:00:00+00:00'],
        ]));
});

test('the User page offers only the account actions the Administrator can take', function (array $state, array $actions): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create($state);

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertInertia(fn (Assert $page): Assert => $page->where('actions', $actions));
})->with([
    'active User' => [[], ['grant_administrator' => true, 'remove_administrator' => false, 'deactivate' => true, 'reactivate' => false]],
    'active Administrator' => [['is_administrator' => true], ['grant_administrator' => false, 'remove_administrator' => true, 'deactivate' => true, 'reactivate' => false]],
    'deactivated User' => [['active' => false], ['grant_administrator' => true, 'remove_administrator' => false, 'deactivate' => false, 'reactivate' => true]],
]);

test('an Administrator\'s own User page offers no account actions', function (): void {
    $administrator = User::factory()->administrator()->create();
    User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $administrator));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('actions', ['grant_administrator' => false, 'remove_administrator' => false, 'deactivate' => false, 'reactivate' => false])
        ->where('isOwnAccount', true));
});

test('a User who is not an Administrator gets 403 on the Administration section', function (string $routeName): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route($routeName, ['user' => $user]));

    $response->assertForbidden();
})->with([
    'section' => ['administration'],
    'Users index' => ['administration.users.index'],
    'User page' => ['administration.users.show'],
]);

test('guests are sent to sign in', function (): void {
    $response = $this->get(route('administration.users.index'));

    $response->assertRedirect(route('login'));
});
