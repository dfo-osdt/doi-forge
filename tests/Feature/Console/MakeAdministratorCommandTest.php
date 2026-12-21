<?php

use App\Enums\AccountEvent;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

test('users:make-administrator makes an existing User an Administrator and records it', function (): void {
    $user = User::factory()->create(['email' => 'ada@example.com']);

    $this->artisan('users:make-administrator', ['email' => 'ada@example.com'])
        ->expectsOutputToContain('ada@example.com is now an Administrator.')
        ->assertSuccessful();

    expect($user->refresh()->is_administrator)->toBeTrue();
    $activity = Activity::query()->sole();
    expect($activity->event)->toBe(AccountEvent::AdministratorGranted->value)
        ->and($activity->subject->is($user))->toBeTrue()
        ->and($activity->causer)->toBeNull();
});

test('users:make-administrator finds the User whatever the letter case of the email', function (): void {
    $user = User::factory()->create(['email' => 'Ada.Lovelace@example.com']);

    $this->artisan('users:make-administrator', ['email' => 'ada.lovelace@EXAMPLE.com'])
        ->expectsOutputToContain('Ada.Lovelace@example.com is now an Administrator.')
        ->assertSuccessful();

    expect($user->refresh()->is_administrator)->toBeTrue();
});

test('users:make-administrator fails with a clear message when no User has that email', function (): void {
    User::factory()->create(['email' => 'ada@example.com']);

    $this->artisan('users:make-administrator', ['email' => 'grace@example.com'])
        ->expectsOutputToContain('No User has the email grace@example.com. They must sign in to DOI Forge once first.')
        ->assertFailed();

    expect(User::query()->where('is_administrator', true)->exists())->toBeFalse()
        ->and(Activity::query()->exists())->toBeFalse();
});

test('users:make-administrator changes nothing for a User who is already an Administrator', function (): void {
    User::factory()->administrator()->create(['email' => 'ada@example.com']);

    $this->artisan('users:make-administrator', ['email' => 'ada@example.com'])
        ->expectsOutputToContain('ada@example.com is already an Administrator.')
        ->assertSuccessful();

    expect(Activity::query()->exists())->toBeFalse();
});
