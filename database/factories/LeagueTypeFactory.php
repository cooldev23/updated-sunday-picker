<?php

namespace Database\Factories;

use App\Models\LeagueType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeagueType>
 */
class LeagueTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
        ];
    }

    /**
     * Configure the standard league type (ID 1).
     */
    public function standard(): static
    {
        return $this->state(fn (): array => [
            'id' => 1,
            'name' => 'Standard',
            'description' => 'Pick the winner of every NFL game each week. Most correct picks wins the week, with Monday Night Football total points as the tiebreaker.',
        ]);
    }

    /**
     * Configure the survivor league type (ID 2).
     */
    public function survivor(): static
    {
        return $this->state(fn (): array => [
            'id' => 2,
            'name' => 'Survivor',
            'description' => 'Pick one winning team each week. If your selected team loses, you are eliminated from the league.',
        ]);
    }

    /**
     * Configure the weighted league type (ID 3).
     */
    public function weighted(): static
    {
        return $this->state(fn (): array => [
            'id' => 3,
            'name' => 'Weighted',
            'description' => 'Pick every game and assign unique confidence weights to each matchup. Earn points equal to the weight of each correct pick.',
        ]);
    }
}
