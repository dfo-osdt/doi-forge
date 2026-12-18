<?php

use App\Models\SignInEvent;
use App\Models\User;

/*
| Every page is checked with axe-core for WCAG and WAI-ARIA violations, in light and
| dark appearance (docs/design.md §3.3). Signed-in pages are also checked in French.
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
    $user = User::factory()->create(['locale' => $locale]);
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
    $user = User::factory()->create();
    SignInEvent::factory()->for($user)->create();
    SignInEvent::factory()->for($user)->refused()->create();
    $this->actingAs($administrator)->post(route('administration.users.administrator.store', $user));

    $visit = visit($page === 'users'
        ? route('administration.users.index')
        : route('administration.users.show', $page === 'own account' ? $administrator : $user));

    if ($isDark) {
        $visit->inDarkMode();
    }

    $visit->assertNoAccessibilityIssues();
})->with([
    'Users index' => ['users'],
    'User page' => ['user'],
    'own User page' => ['own account'],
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
