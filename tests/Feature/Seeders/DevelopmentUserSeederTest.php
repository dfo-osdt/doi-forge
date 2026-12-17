<?php

use App\Models\User;
use Database\Seeders\DevelopmentUserSeeder;

test('the development seeder creates each kind of User to sign in as', function (): void {
    $this->seed(DevelopmentUserSeeder::class);

    expect(User::query()->where('is_administrator', true)->pluck('last_name')->all())->toBe(['Administrator'])
        ->and(User::query()->where('active', false)->pluck('last_name')->all())->toBe(['Deactivated'])
        ->and(User::query()->whereNull('last_signed_in_at')->pluck('last_name')->all())->toBe(['Never-Signed-In'])
        ->and(User::query()->where('last_name', 'Ordinary')->count())->toBe(2);
});

test('re-running the development seeder keeps the same Users', function (): void {
    $this->seed(DevelopmentUserSeeder::class);
    $authProviderIds = User::query()->orderBy('id')->pluck('auth_provider_id')->all();

    $this->seed(DevelopmentUserSeeder::class);

    expect(User::query()->orderBy('id')->pluck('auth_provider_id')->all())->toBe($authProviderIds);
});
