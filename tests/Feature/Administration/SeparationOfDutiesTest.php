<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('AC-05 Administrator grants no ability beyond the Administration section', function (): void {
    $administrator = User::factory()->administrator()->create();

    expect(Gate::forUser($administrator)->allows('administer'))->toBeTrue()
        ->and(Gate::forUser($administrator)->denies('approve'))->toBeTrue();
});

test('AC-05 an Administrator is an Approver only on the Repositories where they hold the Role', function (): void {
    $publications = Repository::factory()->create();
    $data = Repository::factory()->create();
    $administrator = User::factory()->administrator()->withRole(RepositoryRole::Approver, $publications)->create();

    $isApproverOn = fn (Repository $repository): bool => runOnAnotherTeam(
        $repository,
        $administrator,
        fn (): bool => $administrator->hasRole(RepositoryRole::Approver),
    );

    expect($isApproverOn($publications))->toBeTrue()
        ->and($isApproverOn($data))->toBeFalse();
});
