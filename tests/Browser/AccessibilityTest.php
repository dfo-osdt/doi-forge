<?php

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
    $this->actingAs(User::factory()->create(['locale' => $locale]));

    $page = visit(route($routeName));

    if ($isDark) {
        $page->inDarkMode();
    }

    $page->assertNoAccessibilityIssues();
})->with([
    'dashboard' => ['dashboard'],
    'profile settings' => ['profile.edit'],
    'appearance settings' => ['appearance.edit'],
])->with([
    'English' => ['en'],
    'French' => ['fr'],
])->with('appearances');
