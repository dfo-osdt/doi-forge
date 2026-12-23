<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-02 the User page and Account security list the User\'s Roles on every Repository', function (string $page): void {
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
    $user = User::factory()
        ->withRole(RepositoryRole::Approver, $publications)
        ->withRole(RepositoryRole::Submitter, $publications)
        ->withRole(RepositoryRole::Editor, $data)
        ->create();
    $administrator = User::factory()->administrator()->withRole(RepositoryRole::Editor, $publications)->create();

    $response = $page === 'User page'
        ? $this->actingAs($administrator)->get(route('administration.users.show', $user))
        : $this->actingAs($user)->get(route('account-security.show'));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('repositoryRoles', [
            ['datacite_repository_id' => 'FORGE.DATA', 'name_en' => 'Data', 'name_fr' => 'Données', 'active' => false, 'roles' => ['editor']],
            ['datacite_repository_id' => 'FORGE.PUBS', 'name_en' => 'Publications', 'name_fr' => 'Publications scientifiques', 'active' => true, 'roles' => ['submitter', 'approver']],
            ['datacite_repository_id' => 'FORGE.THESES', 'name_en' => 'Theses', 'name_fr' => 'Thèses', 'active' => true, 'roles' => []],
        ]));
})->with(['User page', 'Account security']);
