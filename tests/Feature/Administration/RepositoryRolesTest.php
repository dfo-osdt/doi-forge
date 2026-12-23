<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a User with two Roles on one Repository, one on an inactive Repository and none
 * on a third.
 */
function userWithRoles(): User
{
    $publications = Repository::factory()->create([
        'datacite_repository_id' => 'FORGE.PUBS',
        'name_en' => 'Publications',
        'name_fr' => 'Publications scientifiques',
    ]);
    $data = Repository::factory()->inactive()->create([
        'datacite_repository_id' => 'FORGE.DATA',
        'name_en' => 'Data',
        'name_fr' => 'Données',
    ]);
    Repository::factory()->create([
        'datacite_repository_id' => 'FORGE.THESES',
        'name_en' => 'Theses',
        'name_fr' => 'Thèses',
    ]);

    return User::factory()
        ->withRole(RepositoryRole::Approver, $publications)
        ->withRole(RepositoryRole::Submitter, $publications)
        ->withRole(RepositoryRole::Editor, $data)
        ->create();
}

const EXPECTED_REPOSITORY_ROLES = [
    ['datacite_repository_id' => 'FORGE.DATA', 'name_en' => 'Data', 'name_fr' => 'Données', 'active' => false, 'roles' => ['editor']],
    ['datacite_repository_id' => 'FORGE.PUBS', 'name_en' => 'Publications', 'name_fr' => 'Publications scientifiques', 'active' => true, 'roles' => ['submitter', 'approver']],
    ['datacite_repository_id' => 'FORGE.THESES', 'name_en' => 'Theses', 'name_fr' => 'Thèses', 'active' => true, 'roles' => []],
];

test('AC-02 the User page lists the User\'s Roles on every Repository', function (): void {
    $user = userWithRoles();
    $administrator = User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)->get(route('administration.users.show', $user));

    $response->assertInertia(fn (Assert $page): Assert => $page->where('repositoryRoles', EXPECTED_REPOSITORY_ROLES));
});

test('AC-02 the Repository page lists its Approvers, then its other Editors, but not its Submitters', function (): void {
    $repository = Repository::factory()->create();
    $otherRepository = Repository::factory()->create();
    $grace = User::factory()
        ->withRole(RepositoryRole::Editor, $repository)
        ->withRole(RepositoryRole::Approver, $repository)
        ->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    $ada = User::factory()->deactivated()
        ->withRole(RepositoryRole::Approver, $repository)
        ->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $aaron = User::factory()
        ->withRole(RepositoryRole::Submitter, $repository)
        ->withRole(RepositoryRole::Editor, $repository)
        ->create(['first_name' => 'Aaron', 'last_name' => 'Swartz']);
    User::factory()->withRole(RepositoryRole::Submitter, $repository)->create();
    User::factory()->withRole(RepositoryRole::Editor, $otherRepository)->create();

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.show', $repository));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('roleHolders', [
            ['id' => $ada->id, 'name' => 'Ada Lovelace', 'active' => false, 'roles' => ['approver']],
            ['id' => $grace->id, 'name' => 'Grace Hopper', 'active' => true, 'roles' => ['editor', 'approver']],
            ['id' => $aaron->id, 'name' => 'Aaron Swartz', 'active' => true, 'roles' => ['editor']],
        ]));
});

test('AC-02 Account security lists the User\'s own Roles on every Repository', function (): void {
    $user = userWithRoles();
    User::factory()->withRole(RepositoryRole::Editor, Repository::query()->where('datacite_repository_id', 'FORGE.THESES')->sole())->create();

    $response = $this->actingAs($user)->get(route('account-security.show'));

    $response->assertInertia(fn (Assert $page): Assert => $page->where('repositoryRoles', EXPECTED_REPOSITORY_ROLES));
});
