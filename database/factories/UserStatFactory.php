<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\User;
use App\Models\UserStat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserStat>
 */
class UserStatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $weekGames = fake()->numberBetween(12, 16);
        $weekCorrect = fake()->numberBetween(0, $weekGames);

        return [
            'user_id' => User::factory(),
            'league_id' => League::factory(),
            'week' => fake()->numberBetween(1, 18),
            'total_correct_wk' => $weekCorrect,
            'total_games_wk' => $weekGames,
            'total_correct_yr' => $weekCorrect,
            'total_games_yr' => $weekGames,
        ];
    }

    /**
     * Associate the stat record with a specific user and league.
     */
    public function forUserAndLeague(User $user, League $league): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'league_id' => $league->id,
        ]);
    }

    /**
     * Set stats for a specific NFL week.
     */
    public function forWeek(int $week): static
    {
        return $this->state(fn (): array => [
            'week' => $week,
        ]);
    }
}
