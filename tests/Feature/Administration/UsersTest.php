<?php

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
        ->where('users.data.0', ['id' => $administrator->id, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com'])
        ->where('users.data.1', ['id' => $user->id, 'name' => 'Grace Hopper', 'email' => 'grace@example.com']));
});

test('the Users index finds Users by name or email', function (string $search): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com']);
    $grace = User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'g.hopper@example.org']);

    $response = $this->actingAs($administrator)->get(route('administration.users.index', ['search' => $search]));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('users.data', 1)
        ->where('users.data.0.id', $grace->id)
        ->where('search', $search));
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

test('an Administrator sees a User\'s page', function (): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->deactivated()->create(['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace@example.com']);

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/User')
        ->where('user', [
            'id' => $user->id,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'is_administrator' => false,
            'active' => false,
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
