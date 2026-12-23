<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
| A deactivated Administrator's requests are signed out before they reach a policy
| (EnsureUserIsActive). The policy refuses them too, should that ever change.
*/

test('a deactivated Administrator can take no account action', function (string $ability, array $state): void {
    $deactivatedAdministrator = User::factory()->administrator()->deactivated()->create();
    User::factory()->administrator()->create();
    $user = User::factory()->create($state);

    expect(Gate::forUser($deactivatedAdministrator)->denies($ability, $user))->toBeTrue();
})->with([
    'make Administrator' => ['grantAdministrator', []],
    'remove Administrator' => ['removeAdministrator', ['is_administrator' => true]],
    'deactivate' => ['deactivate', []],
    'reactivate' => ['reactivate', ['active' => false]],
    'change Roles' => ['changeRoles', []],
]);
