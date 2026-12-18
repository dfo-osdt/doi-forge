<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('only Administrators can view Horizon', function (bool $isAdministrator): void {
    $user = User::factory()->create(['is_administrator' => $isAdministrator]);

    expect(Gate::forUser($user)->allows('viewHorizon'))->toBe($isAdministrator);
})->with([
    'Administrator' => [true],
    'not an Administrator' => [false],
]);

test('a guest cannot view Horizon', function (): void {
    expect(Gate::allows('viewHorizon'))->toBeFalse();
});
