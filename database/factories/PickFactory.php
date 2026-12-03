<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\Pick;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pick>
 */
class PickFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id_FK' => User::factory(),
            'league_id_FK' => League::factory(),
            'game_id' => function (): int {
                $schedule = Schedule::query()->noByes()->inRandomOrder()->first()
                    ?? Schedule::factory()->create();

                return $schedule->global_game_id;
            },
            'nfl_week' => fn (array $attributes): int => $this->resolveSchedule((int) $attributes['game_id'])->nfl_week,
            'winner' => function (array $attributes): string {
                $schedule = $this->resolveSchedule((int) $attributes['game_id']);

                return (string) fake()->randomElement([$schedule->home_team, $schedule->away_team]);
            },
            'weighted_order' => null,
            'tiebreaker' => null,
            'correct' => false,
        ];
    }

    /**
     * Associate the pick with a specific scheduled game and optionally pick a specific winner.
     */
    public function forGame(Schedule $schedule, ?string $winner = null): static
    {
        return $this->state(fn (): array => [
            'game_id' => $schedule->global_game_id,
            'nfl_week' => $schedule->nfl_week,
            'winner' => $winner ?? fake()->randomElement([$schedule->home_team, $schedule->away_team]),
        ]);
    }

    /**
     * Associate the pick with a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id_FK' => $user->id,
        ]);
    }

    /**
     * Associate the pick with a specific league.
     */
    public function forLeague(League $league): static
    {
        return $this->state(fn (): array => [
            'league_id_FK' => $league->id,
        ]);
    }

    /**
     * Mark the pick as correct.
     */
    public function correct(): static
    {
        return $this->state(fn (): array => [
            'correct' => true,
        ]);
    }

    /**
     * Mark the pick as incorrect.
     */
    public function incorrect(): static
    {
        return $this->state(fn (): array => [
            'correct' => false,
        ]);
    }

    /**
     * Assign a confidence weight (for weighted leagues).
     */
    public function weighted(int $weight): static
    {
        return $this->state(fn (): array => [
            'weighted_order' => $weight,
        ]);
    }

    /**
     * Assign a Monday Night Football tiebreaker total points prediction.
     */
    public function tiebreaker(?int $points = null): static
    {
        return $this->state(fn (): array => [
            'tiebreaker' => $points ?? fake()->numberBetween(30, 65),
        ]);
    }

    private function resolveSchedule(int $globalGameId): Schedule
    {
        return Schedule::query()->where('global_game_id', $globalGameId)->first()
            ?? Schedule::factory()->create(['global_game_id' => $globalGameId]);
    }
}
