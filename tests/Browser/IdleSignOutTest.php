<?php

declare(strict_types=1);

use App\Enums\SignInEventType;
use App\Models\SignInEvent;
use App\Models\User;

/**
 * Sets the idle timer in seconds instead of the configured minutes, so a test sees
 * the warning and the sign-out within the browser plugin's five-second wait.
 */
function idleSignOutAfter(int $idleSeconds, int $warningSeconds): void
{
    config([
        'session.idle_minutes' => $idleSeconds / 60,
        'session.idle_warning_minutes' => $warningSeconds / 60,
    ]);
}

test('AC-12 warns before signing out an idle User', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'en']));
    idleSignOutAfter(idleSeconds: 1, warningSeconds: 4);

    $page = visit(route('dashboard'));

    $page->assertSee('Are you still there?')
        ->assertSee('Stay signed in')
        ->assertPathIs('/dashboard')
        ->assertNoJavaScriptErrors();
    // Wait for the dialog's fade-in: mid-animation, axe measures its colours half transparent.
    $page->script('async () => { await Promise.all(document.getAnimations().map(animation => animation.finished)) }');
    $page->assertNoAccessibilityIssues();
    expect(SignInEvent::query()->count())->toBe(0);
});

test('AC-12 keeps the session when the User chooses to stay signed in', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'en']));
    idleSignOutAfter(idleSeconds: 3, warningSeconds: 2);

    $page = visit(route('dashboard'));

    $page->click('Stay signed in')
        ->assertDontSee('Are you still there?');

    // The warning comes back only after another idle period, past the first sign-out time.
    $page->assertSee('Are you still there?')
        ->assertPathIs('/dashboard')
        ->assertNoJavaScriptErrors();
    expect(SignInEvent::query()->count())->toBe(0);
});

test('AC-12 signs out an idle User and says why', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'en']));
    idleSignOutAfter(idleSeconds: 1, warningSeconds: 1);

    $page = visit(route('dashboard'));

    $page->assertPathIs('/signed-out')
        ->assertSee('You were signed out because you were inactive.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
    expect(SignInEvent::query()->sole()->event)->toBe(SignInEventType::IdleSignOut);
});
