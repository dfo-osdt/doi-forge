<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;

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
