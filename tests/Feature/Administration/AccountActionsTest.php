<?php

use App\Enums\AccountEvent;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/*
| Each account action: its HTTP method and route, the User before and after, and the
| event recorded in the activity log.
*/
dataset('account actions', [
    'make Administrator' => ['post', 'administration.users.administrator.store', [], ['is_administrator' => true], AccountEvent::AdministratorGranted],
    'remove Administrator' => ['delete', 'administration.users.administrator.destroy', ['is_administrator' => true], ['is_administrator' => false], AccountEvent::AdministratorRemoved],
    'deactivate' => ['post', 'administration.users.deactivation.store', [], ['active' => false], AccountEvent::UserDeactivated],
    'reactivate' => ['delete', 'administration.users.deactivation.destroy', ['active' => false], ['active' => true], AccountEvent::UserReactivated],
]);

test('AU-12 records Administrator grants and removals, deactivations and reactivations', function (string $method, string $routeName, array $before, array $after, AccountEvent $event): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create($before);

    $response = $this->actingAs($administrator)->{$method}(route($routeName, $user));

    $response->assertRedirect(route('administration.users.show', $user));
    $response->assertSessionHasNoErrors();
    expect($user->refresh()->only(array_keys($after)))->toBe($after);
    $activity = Activity::query()->sole();
    expect($activity->log_name)->toBe('account')
        ->and($activity->event)->toBe($event->value)
        ->and($activity->subject->is($user))->toBeTrue();
})->with('account actions');

test('AU-10 records who changed a User\'s access', function (string $method, string $routeName, array $before, array $after, AccountEvent $event): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create($before);

    $this->actingAs($administrator)->{$method}(route($routeName, $user));

    expect(Activity::query()->sole()->causer->is($administrator))->toBeTrue();
})->with('account actions');

test('a User who is not an Administrator gets 403 on the account actions', function (string $method, string $routeName, array $before): void {
    $user = User::factory()->create();
    $target = User::factory()->create($before);

    $response = $this->actingAs($user)->{$method}(route($routeName, $target));

    $response->assertForbidden();
    expect(Activity::query()->count())->toBe(0);
})->with('account actions');

test('an Administrator cannot change their own access', function (string $method, string $routeName): void {
    $administrator = User::factory()->administrator()->create();
    User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)->{$method}(route($routeName, $administrator));

    $response->assertForbidden();
    expect($administrator->refresh()->is_administrator)->toBeTrue()
        ->and($administrator->active)->toBeTrue();
})->with([
    'remove Administrator' => ['delete', 'administration.users.administrator.destroy'],
    'deactivate' => ['post', 'administration.users.deactivation.store'],
]);

test('an action that would change nothing is refused', function (string $method, string $routeName, array $state): void {
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create($state);

    $response = $this->actingAs($administrator)->{$method}(route($routeName, $user));

    $response->assertForbidden();
    expect(Activity::query()->count())->toBe(0);
})->with([
    'make an Administrator Administrator' => ['post', 'administration.users.administrator.store', ['is_administrator' => true]],
    'remove Administrator from a User who is not one' => ['delete', 'administration.users.administrator.destroy', []],
    'deactivate a deactivated User' => ['post', 'administration.users.deactivation.store', ['active' => false]],
    'reactivate an active User' => ['delete', 'administration.users.deactivation.destroy', []],
]);
