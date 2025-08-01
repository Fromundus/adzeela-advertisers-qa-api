<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ScheduledSlot>
 */
class ScheduleSlotsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tv_screen_id' => 1, // Or a default ID if needed
            'slot_name' => $this->faker->word(), // Or a more descriptive name
            'file_type' => 'image', // Set file_type to 'image'
            'schedule_type' => $this->faker->randomElement(['daily']), // Example schedule types
            'schedule_days' => $this->faker->randomElement(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'weekdays', 'weekends']), // Example schedule days
            'media_id' => 3, // Or a default media ID if needed
            'created_by' => 9, // Set created_by to 9
        ];
    }
}
