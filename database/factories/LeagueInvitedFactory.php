<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\LeagueInvited;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeagueInvited>
 */
class LeagueInvitedFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'league_id' => League::factory(),
            'invited' => fake()->safeEmail(),
        ];
    }

    /**
     * Associate the invitation with a specific league.
     */
    public function forLeague(League $league): static
    {
        return $this->state(fn (): array => [
            'league_id' => $league->id,
        ]);
    }
}
