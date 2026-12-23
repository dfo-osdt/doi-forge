<?php

namespace Database\Factories;

use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An active Repository with a unique Repository ID and Prefix.
 *
 * @extends Factory<Repository>
 */
class RepositoryFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name_en' => Str::title($name),
            'name_fr' => Str::title($name).' (FR)',
            'datacite_repository_id' => 'FORGE.'.Str::upper(Str::slug($name, '')),
            'datacite_prefix' => '10.'.fake()->unique()->numberBetween(90000, 98999),
            'datacite_password' => fake()->password(16),
        ];
    }

    /**
     * Indicate that the Repository is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }
}
