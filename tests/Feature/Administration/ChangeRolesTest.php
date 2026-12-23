<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

/**
 * One change as the Roles form sends it: a Role to grant on a Repository, or to remove.
 *
 * @return array{datacite_repository_id: string, role: string, granted: bool}
 */
function roleChange(Repository $repository, string $role, bool $granted): array
{
    return ['datacite_repository_id' => $repository->datacite_repository_id, 'role' => $role, 'granted' => $granted];
}

test('an Administrator grants and removes Roles on several Repositories in one save', function (): void {
    $publications = Repository::factory()->create();
    $data = Repository::factory()->inactive()->create();
    $theses = Repository::factory()->create();
    $user = User::factory()
        ->withRole(RepositoryRole::Submitter, $publications)
        ->withRole(RepositoryRole::Submitter, $data)
        ->withRole(RepositoryRole::Editor, $data)
        ->withRole(RepositoryRole::Submitter, $theses)
        ->create();

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->put(route('administration.users.roles.update', $user), ['changes' => [
            roleChange($publications, 'editor', granted: true),
            roleChange($publications, 'approver', granted: true),
            roleChange($data, 'submitter', granted: false),
            roleChange($data, 'editor', granted: false),
        ]]);

    $response->assertRedirect(route('administration.users.show', $user));
    $response->assertSessionHasNoErrors();
    expect(rolesOn($publications, $user))->toBe(['approver', 'editor', 'submitter'])
        ->and(rolesOn($data, $user))->toBe([])
        ->and(rolesOn($theses, $user))->toBe(['submitter']);
});

test('changing a User\'s Roles leaves other Users\' Roles alone', function (): void {
    $repository = Repository::factory()->create();
    $user = User::factory()->withRole(RepositoryRole::Editor, $repository)->create();
    $otherUser = User::factory()->withRole(RepositoryRole::Editor, $repository)->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->put(route('administration.users.roles.update', $user), ['changes' => [
            roleChange($repository, 'editor', granted: false),
        ]]);

    expect(rolesOn($repository, $user))->toBe([])
        ->and(rolesOn($repository, $otherUser))->toBe(['editor']);
});

test('AU-12 records each Role granted or removed with the Role and the Repository', function (): void {
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.PUBS']);
    $user = User::factory()
        ->withRole(RepositoryRole::Submitter, $repository)
        ->withRole(RepositoryRole::Editor, $repository)
        ->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->put(route('administration.users.roles.update', $user), ['changes' => [
            roleChange($repository, 'approver', granted: true),
            roleChange($repository, 'editor', granted: false),
        ]]);

    $activities = Activity::query()->orderBy('event')->get();
    expect($activities->map(fn (Activity $activity): array => [$activity->log_name, $activity->event, $activity->properties->toArray()])->all())->toBe([
        ['account', 'role_granted', ['role' => 'approver', 'datacite_repository_id' => 'FORGE.PUBS']],
        ['account', 'role_removed', ['role' => 'editor', 'datacite_repository_id' => 'FORGE.PUBS']],
    ])->and($activities->every(fn (Activity $activity): bool => $activity->subject->is($user)))->toBeTrue();
});

test('AU-10 records who granted a Role', function (): void {
    $administrator = User::factory()->administrator()->create();
    $repository = Repository::factory()->create();

    $this->actingAs($administrator)
        ->put(route('administration.users.roles.update', User::factory()->create()), ['changes' => [
            roleChange($repository, 'approver', granted: true),
        ]]);

    expect(Activity::query()->sole()->causer->is($administrator))->toBeTrue();
});

test('saving without changing a Role logs nothing', function (): void {
    $repository = Repository::factory()->create();
    $user = User::factory()->withRole(RepositoryRole::Submitter, $repository)->create();
    $administrator = User::factory()->administrator()->create();

    $alreadySo = $this->actingAs($administrator)->put(route('administration.users.roles.update', $user), ['changes' => [
        roleChange($repository, 'submitter', granted: true),
        roleChange($repository, 'editor', granted: false),
    ]]);
    $empty = $this->actingAs($administrator)->put(route('administration.users.roles.update', $user), ['changes' => []]);

    $alreadySo->assertSessionHasNoErrors();
    $empty->assertSessionHasNoErrors();
    expect(rolesOn($repository, $user))->toBe(['submitter'])
        ->and(Activity::query()->count())->toBe(0);
});

test('an Administrator can change their own Roles', function (): void {
    $repository = Repository::factory()->create();
    $administrator = User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)
        ->put(route('administration.users.roles.update', $administrator), ['changes' => [
            roleChange($repository, 'approver', granted: true),
        ]]);

    $response->assertRedirect(route('administration.users.show', $administrator));
    expect(rolesOn($repository, $administrator))->toBe(['approver']);
});

test('a User who is not an Administrator can\'t change another User\'s Roles', function (): void {
    $repository = Repository::factory()->create();
    $user = User::factory()->withRole(RepositoryRole::Approver, $repository)->create();
    $target = User::factory()->create();

    $response = $this->actingAs($user)
        ->put(route('administration.users.roles.update', $target), ['changes' => [
            roleChange($repository, 'editor', granted: true),
        ]]);

    $response->assertForbidden();
    expect(rolesOn($repository, $target))->toBe([])
        ->and(Activity::query()->count())->toBe(0);
});

test('a User who is not an Administrator can\'t change their own Roles', function (): void {
    $repository = Repository::factory()->create();
    $user = User::factory()->withRole(RepositoryRole::Submitter, $repository)->create();

    $response = $this->actingAs($user)
        ->put(route('administration.users.roles.update', $user), ['changes' => [
            roleChange($repository, 'approver', granted: true),
        ]]);

    $response->assertForbidden();
    expect(rolesOn($repository, $user))->toBe(['submitter']);
});

test('a deactivated Administrator can\'t change Roles', function (): void {
    $repository = Repository::factory()->create();
    $user = User::factory()->create();

    $response = $this->actingAs(User::factory()->administrator()->deactivated()->create())
        ->put(route('administration.users.roles.update', $user), ['changes' => [
            roleChange($repository, 'editor', granted: true),
        ]]);

    $response->assertRedirect(route('login'));
    expect(rolesOn($repository, $user))->toBe([]);
});

test('an invalid change is refused and nothing is saved', function (array $invalidChange, string $errorKey, string $message): void {
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.PUBS']);
    $user = User::factory()->withRole(RepositoryRole::Submitter, $repository)->create();

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->put(route('administration.users.roles.update', $user), ['changes' => [
            roleChange($repository, 'approver', granted: true),
            $invalidChange,
        ]]);

    $response->assertSessionHasErrors([$errorKey => $message]);
    expect(rolesOn($repository, $user))->toBe(['submitter'])
        ->and(Activity::query()->count())->toBe(0);
})->with([
    'an unknown Role' => [
        ['datacite_repository_id' => 'FORGE.PUBS', 'role' => 'superuser', 'granted' => true],
        'changes.1.role',
        'The selected Role is invalid.',
    ],
    'an unknown Repository' => [
        ['datacite_repository_id' => 'FORGE.UNKNOWN', 'role' => 'editor', 'granted' => true],
        'changes.1.datacite_repository_id',
        'The selected DataCite Repository ID is invalid.',
    ],
    'neither granted nor removed' => [
        ['datacite_repository_id' => 'FORGE.PUBS', 'role' => 'editor'],
        'changes.1.granted',
        'The Role change field is required.',
    ],
]);

test('granting a Role sends no notification', function (): void {
    Notification::fake();
    $repository = Repository::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->put(route('administration.users.roles.update', User::factory()->create()), ['changes' => [
            roleChange($repository, 'approver', granted: true),
        ]]);

    Notification::assertNothingSent();
});

test('Account changes gives the Role, the Repository and who granted it', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.PUBS']);
    $user = User::factory()->create();
    $this->travelTo('2026-12-01 09:00:00');
    $this->actingAs($administrator)->put(route('administration.users.roles.update', $user), ['changes' => [
        roleChange($repository, 'approver', granted: true),
    ]]);
    $this->travelBack();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertInertia(fn (Assert $page): Assert => $page->where('accountChanges', [[
        'event' => 'role_granted',
        'role' => 'approver',
        'datacite_repository_id' => 'FORGE.PUBS',
        'causer_name' => 'Ada Lovelace',
        'created_at' => '2026-12-01T09:00:00+00:00',
    ]]));
});

test('deactivating and reactivating a User leaves their Roles unchanged', function (): void {
    $administrator = User::factory()->administrator()->create();
    $repository = Repository::factory()->create();
    $user = User::factory()
        ->withRole(RepositoryRole::Editor, $repository)
        ->withRole(RepositoryRole::Approver, $repository)
        ->create();

    $this->actingAs($administrator)->post(route('administration.users.deactivation.store', $user));
    $rolesWhileDeactivated = rolesOn($repository, $user);
    $this->actingAs($administrator)->delete(route('administration.users.deactivation.destroy', $user));

    expect($rolesWhileDeactivated)->toBe(['approver', 'editor'])
        ->and(rolesOn($repository, $user))->toBe(['approver', 'editor'])
        ->and($user->refresh()->active)->toBeTrue();
});
