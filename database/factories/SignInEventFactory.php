<?php

namespace Database\Factories;

use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use App\Enums\SignInRefusalReason;
use App\Models\SignInEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A successful sign-in by default.
 *
 * @extends Factory<SignInEvent>
 */
class SignInEventFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'auth_provider' => fn (array $attributes) => User::query()->find($attributes['user_id'])?->auth_provider,
            'auth_provider_id' => fn (array $attributes) => User::query()->find($attributes['user_id'])?->auth_provider_id,
            'event' => SignInEventType::SignIn,
            'outcome' => SignInOutcome::Succeeded,
            'reason' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'created_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }

    /**
     * Indicate that the record is a sign-out.
     */
    public function signOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'event' => SignInEventType::SignOut,
        ]);
    }

    /**
     * Indicate that DOI Forge refused the sign-in, for a deactivated User.
     */
    public function refused(): static
    {
        return $this->state(fn (array $attributes) => [
            'event' => SignInEventType::Refusal,
            'outcome' => SignInOutcome::Refused,
            'reason' => SignInRefusalReason::DeactivatedUser,
        ]);
    }
}
