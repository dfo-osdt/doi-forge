<?php

use App\Enums\SignInEventType;
use App\Enums\SignInRefusalReason;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('AC-03 refuses a deactivated User and ends their sessions', function (): void {
    config(['session.driver' => 'database']);
    $administrator = User::factory()->administrator()->create();
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    DB::table('sessions')->insert([
        ['id' => 'user-laptop', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'user-phone', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'other-user', 'user_id' => $otherUser->id, 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    $this->actingAs($administrator)->post(route('administration.users.deactivation.store', $user));

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'other-user')->exists())->toBeTrue();
});

test('AC-03 signs out a request from an existing session of a deactivated User', function (): void {
    $user = User::factory()->create(['locale' => 'en']);
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $user->forceFill(['active' => false])->save();

    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => "You can't sign in to DOI Forge. Contact support."]);
    $this->assertGuest();
    expect($user->signInEvents()->sole())
        ->event->toBe(SignInEventType::Refusal)
        ->reason->toBe(SignInRefusalReason::DeactivatedUser);
});
