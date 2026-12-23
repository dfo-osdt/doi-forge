<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Saloon\Http\Faking\MockResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use VincentAuger\DataCiteSdk\Requests\Auth\CheckCredentials;
use VincentAuger\DataCiteSdk\Requests\Repositories\GetRepository;

/**
 * The names of the Roles the User holds on the Repository.
 *
 * @return list<string>
 */
function rolesOn(Repository $repository, User $user): array
{
    return runOnAnotherTeam($repository, $user, fn (): array => $user->getRoleNames()->all());
}

/**
 * Runs the one-off backfill migration again, as on a database that already has Users and
 * Repositories.
 */
function runSubmitterBackfill(): void
{
    (require database_path('migrations/2026_12_23_170156_give_existing_users_submitter_on_existing_repositories.php'))->up();
}

test('the Submitter, Editor and Approver Roles exist after migrating, with no seeder run', function (): void {
    expect(Role::query()->orderBy('id')->pluck('name')->all())->toBe(['submitter', 'editor', 'approver']);
});

test('AC-06 a Role held on one Repository gives nothing on another', function (): void {
    [$publications, $data] = Repository::factory()->count(2)->create();
    $user = User::factory()->withRole(RepositoryRole::Approver, $publications)->create();

    expect(rolesOn($publications, $user))->toBe(['approver'])
        ->and(rolesOn($data, $user))->toBe([])
        ->and($user->hasRole(RepositoryRole::Approver))->toBeFalse();
});

test('a User created at first sign-in is a Submitter on every Repository, active or not', function (): void {
    configureEntraTenant();
    $active = Repository::factory()->create();
    $inactive = Repository::factory()->inactive()->create();
    fakeEntraUser();

    $this->get(route('entra.callback'));

    $user = User::query()->sole();
    expect(rolesOn($active, $user))->toBe(['submitter'])
        ->and(rolesOn($inactive, $user))->toBe(['submitter'])
        ->and(Activity::query()->count())->toBe(0);
});

test('a User added from the directory is a Submitter on every Repository, active or not', function (): void {
    $active = Repository::factory()->create();
    $inactive = Repository::factory()->inactive()->create();
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->post(route('administration.directory.people.store'), ['provider_id' => '00000000-0000-4000-8000-000000000101']);

    $user = User::query()->where('auth_provider_id', '00000000-0000-4000-8000-000000000101')->sole();
    expect(rolesOn($active, $user))->toBe(['submitter'])
        ->and(rolesOn($inactive, $user))->toBe(['submitter'])
        ->and(rolesOn($active, $administrator))->toBe([])
        ->and(Activity::query()->pluck('event')->all())->toBe(['added_from_directory']);
});

test('adding a Repository makes every User a Submitter on it, including deactivated Users', function (): void {
    fakeDataCite([
        GetRepository::class => dataCiteRepositoryResponse(),
        CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200),
    ]);
    $existing = Repository::factory()->create();
    $administrator = User::factory()->administrator()->create();
    $deactivated = User::factory()->deactivated()->create();

    $this->actingAs($administrator)->post(route('administration.repositories.store'), [
        'repository_id' => 'FORGE.REPO',
        'prefix' => '10.80240',
        'name_en' => 'Forge Repository',
        'name_fr' => 'Dépôt Forge',
        'password' => 'correct-horse-battery-staple',
    ]);

    $added = Repository::query()->where('datacite_repository_id', 'FORGE.REPO')->sole();
    expect(rolesOn($added, $administrator))->toBe(['submitter'])
        ->and(rolesOn($added, $deactivated))->toBe(['submitter'])
        ->and(rolesOn($existing, $deactivated))->toBe([])
        ->and(Activity::query()->pluck('event')->all())->toBe(['repository_added']);
});

test('a returning User doesn\'t regain a Submitter Role that was removed', function (): void {
    configureEntraTenant();
    $repository = Repository::factory()->create();
    fakeEntraUser();
    $this->get(route('entra.callback'));
    $user = User::query()->sole();
    expect(rolesOn($repository, $user))->toBe(['submitter']);
    runOnAnotherTeam($repository, $user, fn (): User => $user->removeRole(RepositoryRole::Submitter));
    Auth::logout();

    $this->get(route('entra.callback'));

    $this->assertAuthenticatedAs($user);
    expect(rolesOn($repository, $user))->toBe([]);
});

test('the backfill makes existing Users Submitters on existing Repositories and writes one log entry', function (): void {
    $active = Repository::factory()->create();
    $inactive = Repository::factory()->inactive()->create();
    $user = User::factory()->create();
    $deactivated = User::factory()->deactivated()->create();

    runSubmitterBackfill();

    foreach ([$user, $deactivated] as $existingUser) {
        expect(rolesOn($active, $existingUser))->toBe(['submitter'])
            ->and(rolesOn($inactive, $existingUser))->toBe(['submitter']);
    }
    $activity = Activity::query()->sole();
    expect($activity)
        ->log_name->toBe('role')
        ->event->toBe('submitter_backfilled')
        ->causer->toBeNull()
        ->properties->toArray()->toBe(['users' => 2, 'repositories' => 2]);
});

test('the backfill logs nothing on a new installation', function (): void {
    runSubmitterBackfill();

    expect(Activity::query()->count())->toBe(0);
});
