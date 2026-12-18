<?php

use Illuminate\Support\Facades\Schema;

test('IA-05 Users have no column for a password or second factor', function (string $column): void {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasColumn('users', $column))->toBeFalse();
})->with([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
]);

test('IA-05 there is no table for password reset tokens', function (): void {
    expect(Schema::hasTable('password_reset_tokens'))->toBeFalse();
});
