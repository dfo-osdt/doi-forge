<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;

test('an Administrator changes Roles on several Repositories with the keyboard and saves once', function (string $locale, array $texts): void {
    $publications = Repository::factory()->create(['datacite_repository_id' => 'FORGE.PUBS']);
    $data = Repository::factory()->inactive()->create(['datacite_repository_id' => 'FORGE.DATA']);
    $user = User::factory()
        ->withRole(RepositoryRole::Submitter, $publications)
        ->withRole(RepositoryRole::Editor, $data)
        ->create();
    $this->actingAs(User::factory()->administrator()->create(['locale' => $locale]));

    $page = visit(route('administration.users.show', $user));

    $page->assertSeeIn('[data-test="change-roles"]', $texts['inactive'])
        ->assertAriaAttribute('[data-test="role-FORGE.PUBS-submitter"]', 'checked', 'true')
        ->assertAriaAttribute('[data-test="role-FORGE.PUBS-approver"]', 'checked', 'false')
        ->keys('[data-test="role-FORGE.PUBS-approver"]', 'Space')
        ->keys('[data-test="role-FORGE.DATA-editor"]', 'Space')
        ->keys('[data-test="save-roles"]', 'Enter')
        ->assertSeeIn('[data-test="change-roles"]', $texts['saved'])
        ->assertAriaAttribute('[data-test="role-FORGE.PUBS-approver"]', 'checked', 'true')
        ->assertAriaAttribute('[data-test="role-FORGE.DATA-editor"]', 'checked', 'false')
        ->assertSeeIn('[data-test="account-changes"]', $texts['granted'])
        ->assertSeeIn('[data-test="account-changes"]', $texts['granted on'])
        ->assertSeeIn('[data-test="account-changes"]', $texts['removed'])
        ->assertSeeIn('[data-test="account-changes"]', $texts['removed on'])
        ->assertNoJavaScriptErrors();
    expect(rolesOn($publications, $user))->toBe(['approver', 'submitter'])
        ->and(rolesOn($data, $user))->toBe([]);
})->with([
    'English' => ['en', [
        'inactive' => 'Inactive',
        'saved' => 'Saved.',
        'granted' => 'Role granted',
        'granted on' => 'Approver on FORGE.PUBS',
        'removed' => 'Role removed',
        'removed on' => 'Editor on FORGE.DATA',
    ]],
    'French' => ['fr', [
        'inactive' => 'Inactif',
        'saved' => 'Enregistré.',
        'granted' => 'Rôle accordé',
        'granted on' => 'Approbateur dans FORGE.PUBS',
        'removed' => 'Rôle retiré',
        'removed on' => 'Rédacteur dans FORGE.DATA',
    ]],
]);

test('saving from a page opened earlier keeps a Role another Administrator granted meanwhile', function (): void {
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.PUBS']);
    $user = User::factory()->withRole(RepositoryRole::Submitter, $repository)->create();
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));
    $page = visit(route('administration.users.show', $user));
    $page->assertPresent('[data-test="role-FORGE.PUBS-editor"]');
    runOnAnotherTeam($repository, $user, fn (): User => $user->assignRole(RepositoryRole::Approver));

    $page->click('[data-test="role-FORGE.PUBS-editor"]')
        ->click('[data-test="save-roles"]')
        ->assertSeeIn('[data-test="change-roles"]', 'Saved.')
        ->assertAriaAttribute('[data-test="role-FORGE.PUBS-approver"]', 'checked', 'true')
        ->assertNoJavaScriptErrors();

    expect(rolesOn($repository, $user))->toBe(['approver', 'editor', 'submitter']);
});

test('only a User who has never signed in gets the reminder about their Entra assignment', function (): void {
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));
    $newcomer = User::factory()->neverSignedIn()->create();
    $user = User::factory()->create();

    visit(route('administration.users.show', $newcomer))
        ->assertPresent('[data-test="entra-assignment"]')
        ->assertNoJavaScriptErrors();
    visit(route('administration.users.show', $user))
        ->assertPresent('[data-test="change-roles"]')
        ->assertMissing('[data-test="entra-assignment"]')
        ->assertNoJavaScriptErrors();
});

test('the Repository page links each Approver to their User page', function (): void {
    $repository = Repository::factory()->create();
    $approver = User::factory()
        ->withRole(RepositoryRole::Approver, $repository)
        ->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));

    $page = visit(route('administration.repositories.show', $repository));

    $page->assertSeeIn('[data-test="role-holders"]', 'Approver')
        ->assertMissing('[data-test="no-active-approver"]')
        ->click('Grace Hopper')
        ->assertPresent('[data-test="change-roles"]')
        ->assertPathIs(route('administration.users.show', $approver, absolute: false))
        ->assertNoJavaScriptErrors();
});

test('the Repository page says when no active User can approve', function (): void {
    $repository = Repository::factory()->create();
    User::factory()->deactivated()->withRole(RepositoryRole::Approver, $repository)->create();
    User::factory()->withRole(RepositoryRole::Editor, $repository)->create();
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));

    $page = visit(route('administration.repositories.show', $repository));

    $page->assertPresent('[data-test="no-active-approver"]')
        ->assertSeeIn('[data-test="role-holders"]', 'Deactivated')
        ->assertNoJavaScriptErrors();
});

test('the Users index shows Roles that differ from the default and filters to Editors and Approvers', function (string $locale, array $texts): void {
    $publications = Repository::factory()->create(['datacite_repository_id' => 'FORGE.PUBS']);
    $data = Repository::factory()->create(['datacite_repository_id' => 'FORGE.DATA']);
    User::factory()
        ->withRole(RepositoryRole::Submitter, $publications)
        ->withRole(RepositoryRole::Approver, $publications)
        ->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    $this->actingAs(User::factory()->administrator()
        ->withRole(RepositoryRole::Submitter, $publications)
        ->withRole(RepositoryRole::Submitter, $data)
        ->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'locale' => $locale]));

    $page = visit(route('administration.users.index'));

    $page->assertSeeIn('[data-test="users"]', $texts['approver'])
        ->assertSeeIn('[data-test="users"]', $texts['removed'])
        ->assertSeeIn('[data-test="users"]', $texts['default'])
        ->click('[data-test="filter-editor_or_approver"]')
        ->click('[data-test="search-users"]')
        ->assertDontSeeIn('[data-test="users"]', 'Ada Lovelace')
        ->assertSeeIn('[data-test="users"]', 'Grace Hopper')
        ->assertAttributeContains('[data-test="export-users"]', 'href', 'editor_or_approver=1')
        ->assertNoJavaScriptErrors();
})->with([
    'English' => ['en', ['approver' => 'Approver: FORGE.PUBS', 'removed' => 'Submitter removed: FORGE.DATA', 'default' => 'Default']],
    'French' => ['fr', ['approver' => 'Approbateur : FORGE.PUBS', 'removed' => 'Déposant retiré : FORGE.DATA', 'default' => 'Par défaut']],
]);

test('Account security shows Roles and marks inactive Repositories in the User\'s language', function (string $locale, array $texts): void {
    $active = Repository::factory()->create(['name_en' => 'Publications', 'name_fr' => 'Publications scientifiques']);
    $inactive = Repository::factory()->inactive()->create(['name_en' => 'Old Data', 'name_fr' => 'Anciennes données']);
    $this->actingAs(User::factory()
        ->withRole(RepositoryRole::Submitter, $active)
        ->withRole(RepositoryRole::Approver, $active)
        ->create(['locale' => $locale]));

    $page = visit(route('account-security.show'));

    foreach ($texts as $text) {
        $page->assertSeeIn('[data-test="repository-roles"]', $text);
    }
    $page->assertNoJavaScriptErrors();
})->with([
    'English' => ['en', ['Publications', 'Submitter', 'Approver', 'Old Data', 'Inactive', 'No Role']],
    'French' => ['fr', ['Publications scientifiques', 'Déposant', 'Approbateur', 'Anciennes données', 'Inactif', 'Aucun rôle']],
]);
