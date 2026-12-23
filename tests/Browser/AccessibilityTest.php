<?php

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\SignInEvent;
use App\Models\User;
use VincentAuger\DataCiteSdk\Requests\Repositories\GetRepository;

/*
| Every page is checked with axe-core for WCAG and WAI-ARIA violations, in light and
| dark appearance. Signed-in pages are also checked in French.
*/

dataset('appearances', [
    'light' => [false],
    'dark' => [true],
]);

test('guest pages have no accessibility issues', function (string $routeName, bool $isDark): void {
    $page = visit(route($routeName));

    if ($isDark) {
        $page->inDarkMode();
    }

    $page->assertNoAccessibilityIssues();
})->with([
    'welcome' => ['home'],
    'sign in' => ['login'],
    'signed out' => ['signed-out'],
])->with('appearances');

test('signed-in pages have no accessibility issues', function (string $routeName, string $locale, bool $isDark): void {
    $user = User::factory()
        ->withRole(RepositoryRole::Submitter, Repository::factory()->create())
        ->withRole(RepositoryRole::Editor, Repository::factory()->inactive()->create())
        ->withRole(RepositoryRole::Approver, Repository::factory()->create())
        ->create(['locale' => $locale]);
    SignInEvent::factory()->for($user)->create();
    SignInEvent::factory()->for($user)->signOut()->create();
    SignInEvent::factory()->for($user)->refused()->create();
    $this->actingAs($user);

    $page = visit(route($routeName));

    if ($isDark) {
        $page->inDarkMode();
    }

    $page->assertNoAccessibilityIssues();
})->with([
    'dashboard' => ['dashboard'],
    'profile settings' => ['profile.edit'],
    'appearance settings' => ['appearance.edit'],
    'account security settings' => ['account-security.show'],
])->with([
    'English' => ['en'],
    'French' => ['fr'],
])->with('appearances');

test('the collapsed sidebar has no accessibility issues', function (bool $isDark): void {
    $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']));

    $page = visit(route('dashboard'));

    if ($isDark) {
        $page->inDarkMode();
    }

    $page->click('[data-sidebar="trigger"]')
        ->assertPresent('[data-state="collapsed"]')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
})->with('appearances');

test('Administration pages have no accessibility issues', function (string $page, string $locale, bool $isDark): void {
    $administrator = User::factory()->administrator()->create(['locale' => $locale]);
    $user = User::factory()
        ->withRole(RepositoryRole::Submitter, Repository::factory()->create())
        ->withRole(RepositoryRole::Editor, Repository::factory()->inactive()->create())
        ->create();
    SignInEvent::factory()->for($user)->create();
    SignInEvent::factory()->for($user)->refused()->create();
    $this->actingAs($administrator)->post(route('administration.users.administrator.store', $user));
    $this->actingAs($administrator)->put(route('administration.users.roles.update', $user), ['changes' => [
        ['datacite_repository_id' => Repository::query()->firstOrFail()->datacite_repository_id, 'role' => 'approver', 'granted' => true],
    ]]);

    $visit = visit(match ($page) {
        'users' => route('administration.users.index'),
        'user' => route('administration.users.show', $user),
        'never signed in' => route('administration.users.show', User::factory()->neverSignedIn()->create()),
        'own account' => route('administration.users.show', $administrator),
    });

    if ($isDark) {
        $visit->inDarkMode();
    }

    $visit->assertNoAccessibilityIssues();
})->with([
    'Users index' => ['users'],
    'User page' => ['user'],
    'User page of someone who has never signed in' => ['never signed in'],
    'own User page' => ['own account'],
])->with([
    'English' => ['en'],
    'French' => ['fr'],
])->with('appearances');

test('Repository pages have no accessibility issues', function (string $page, string $locale, bool $isDark): void {
    $this->actingAs(User::factory()->administrator()->create(['locale' => $locale]));
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.EXISTING']);
    User::factory()->deactivated()->withRole(RepositoryRole::Approver, $repository)->create();
    fakeDataCite([GetRepository::class => match ($page) {
        'refused' => dataCiteRepositoryResponse(['isActive' => false]),
        default => dataCiteRepositoryResponse(prefixes: ['10.80240', '10.80241']),
    }]);

    $visit = visit(match ($page) {
        'index' => route('administration.repositories.index'),
        'show' => route('administration.repositories.show', $repository),
        'add' => route('administration.repositories.create'),
        'complete' => route('administration.repositories.create', ['repository_id' => 'FORGE.REPO']),
        'refused' => route('administration.repositories.create', ['repository_id' => 'FORGE.REPO']),
        'already added' => route('administration.repositories.create', ['repository_id' => 'FORGE.EXISTING']),
        'edit' => route('administration.repositories.edit', $repository),
    });

    if ($isDark) {
        $visit->inDarkMode();
    }

    $visit->assertPresent(match ($page) {
        'index' => '[data-test="repositories"]',
        'show' => '[data-test="repository-details"]',
        'add' => '[data-test="look-up-repository"]',
        'complete' => '[data-test="save-repository"]',
        'refused' => '[data-test="refusal"]',
        'already added' => '[data-test="already-added"]',
        'edit' => '[data-test="replace-password"]',
    })->assertNoJavaScriptErrors()->assertNoAccessibilityIssues();
})->with([
    'Repositories index' => ['index'],
    'Repository page' => ['show'],
    'add form' => ['add'],
    'add form with DataCite details' => ['complete'],
    'add form with a refusal' => ['refused'],
    'add form for a Repository already added' => ['already added'],
    'edit page' => ['edit'],
])->with([
    'English' => ['en'],
    'French' => ['fr'],
])->with('appearances');

test('the previous sign-in notice has no accessibility issues', function (string $locale, bool $isDark): void {
    $user = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'locale' => $locale]);
    SignInEvent::factory()->for($user)->create(['created_at' => '2026-12-10 14:05:00']);

    $page = visit(route('login'));

    if ($isDark) {
        $page->inDarkMode();
    }

    $page->click('Ada Lovelace')
        ->assertPresent('[data-test="previous-sign-in"]')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
})->with([
    'English' => ['en'],
    'French' => ['fr'],
])->with('appearances');
