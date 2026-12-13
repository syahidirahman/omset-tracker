<?php

namespace Database\Factories;

use App\Models\OmsetEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OmsetEntry>
 */
class OmsetEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('-90 days', 'today')->format('Y-m-d'),
            'omset' => fake()->randomFloat(2, 100000, 15000000),
        ];
    }
}
