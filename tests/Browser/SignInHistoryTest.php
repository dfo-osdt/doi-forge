<?php

declare(strict_types=1);

use App\Models\SignInEvent;
use App\Models\User;

test('moving to another page of sign-in history shows that page\'s times', function (): void {
    $user = User::factory()->create(['locale' => 'en']);
    SignInEvent::factory()->for($user)->count(20)->create(['created_at' => now()->subMinutes(3)]);
    SignInEvent::factory()->for($user)->create(['created_at' => now()->subWeeks(3)]);
    $this->actingAs($user);

    $page = visit(route('account-security.show'));

    $page->assertSee('3 minutes ago')
        ->click('[aria-label="Page 2"]')
        ->assertSee('3 weeks ago')
        ->assertDontSee('3 minutes ago')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
});
