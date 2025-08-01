<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TvScreen>
 */
class TvScreenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'playlist_id' => 1, // Set playlist_id to 1
            'name' => $this->faker->name(),
            'address' => $this->faker->address(),
            'zip_code' => $this->faker->postcode(),
            'setup' => $this->faker->sentence(), // Or a more relevant value
            'size' => $this->faker->randomElement(['Portrait', 'Landscape']), // Example sizes
            'tv_screen_location' => $this->faker->optional()->randomElement(['Mall', 'Restaurant', 'Bus']), // Optional value
            'device_id' => $this->faker->uuid(), // Generates a UUID
            'created_by' => 3, // Set created_by to 3 (user ID)
        ];
    }
}
