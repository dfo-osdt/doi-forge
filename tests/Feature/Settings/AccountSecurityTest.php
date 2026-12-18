<?php

use App\Models\SignInEvent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-09 lists the User\'s sign-in history', function (): void {
    $user = User::factory()->create();
    SignInEvent::factory()->for($user)->create([
        'ip_address' => '203.0.113.7',
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/146.0',
        'created_at' => '2026-12-10 14:05:00',
    ]);
    SignInEvent::factory()->for($user)->signOut()->create(['created_at' => '2026-12-10 15:00:00']);
    SignInEvent::factory()->for($user)->refused()->create(['created_at' => '2026-12-09 07:45:00']);
    SignInEvent::factory()->create(['created_at' => '2026-12-11 09:00:00']);

    $response = $this->actingAs($user)->get(route('account-security.show'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('settings/AccountSecurity')
        ->has('signIns.data', 3)
        ->where('signIns.data.0.event', 'sign_out')
        ->where('signIns.data.1', [
            'event' => 'sign_in',
            'outcome' => 'succeeded',
            'ip_address' => '203.0.113.7',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/146.0',
            'browser' => 'Firefox 146',
            'platform' => 'Windows',
            'created_at' => '2026-12-10T14:05:00+00:00',
        ])
        ->where('signIns.data.2.outcome', 'refused')
        ->missing('signIns.data.2.reason'));
});

test('the sign-in history shows 20 records a page', function (): void {
    $user = User::factory()->create();
    SignInEvent::factory()->for($user)->count(20)->create(['created_at' => '2026-12-10 14:05:00']);
    SignInEvent::factory()->for($user)->create(['created_at' => '2026-11-30 08:00:00']);

    $response = $this->actingAs($user)->get(route('account-security.show', ['page' => 2]));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('signIns.data', 1)
        ->where('signIns.data.0.created_at', '2026-11-30T08:00:00+00:00')
        ->where('signIns.meta.total', 21));
});

test('AC-09 shows the User\'s current access', function (bool $isAdministrator): void {
    $user = User::factory()->create(['is_administrator' => $isAdministrator]);

    $response = $this->actingAs($user)->get(route('account-security.show'));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('access', ['is_administrator' => $isAdministrator]));
})->with([
    'Administrator' => [true],
    'not an Administrator' => [false],
]);

test('guests are sent to sign in', function (): void {
    $response = $this->get(route('account-security.show'));

    $response->assertRedirect(route('login'));
});
