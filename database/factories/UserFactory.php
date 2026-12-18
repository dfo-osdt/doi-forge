<?php

namespace Database\Factories;

use App\Enums\AuthProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'auth_provider' => AuthProvider::Entra,
            'auth_provider_id' => fake()->unique()->uuid(),
            'locale' => fake()->randomElement(['en', 'fr']),
            'active' => true,
            'is_administrator' => false,
            'last_signed_in_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }

    /**
     * Indicate that the User is an Administrator.
     */
    public function administrator(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_administrator' => true,
        ]);
    }

    /**
     * Indicate that the User has been deactivated.
     */
    public function deactivated(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }

    /**
     * Indicate that the User was added from the directory by another User.
     */
    public function addedBy(User $addedBy): static
    {
        return $this->state(fn (array $attributes) => [
            'added_by_id' => $addedBy->id,
        ]);
    }

    /**
     * Indicate that the User was added from the directory and has never signed in.
     */
    public function neverSignedIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_signed_in_at' => null,
        ]);
    }
}
