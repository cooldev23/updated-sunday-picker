<?php

namespace Database\Factories;

use App\Models\CurrentWeek;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Cache;

/**
 * @extends Factory<CurrentWeek>
 */
class CurrentWeekFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'current_nfl_week' => '1',
            'previous_nfl_week' => null,
            'current_nfl_season' => 2026,
            'games_locked' => false,
            'locked_datetime' => null,
        ];
    }

    /**
     * Clear the cached currentWeek value whenever a CurrentWeek row is created.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (): void {
            Cache::forget('currentWeek');
        });
    }

    /**
     * Set a specific NFL week (1-18).
     */
    public function week(int $week): static
    {
        return $this->state(fn (): array => [
            'current_nfl_week' => (string) $week,
            'previous_nfl_week' => $week > 1 ? $week - 1 : null,
        ]);
    }

    /**
     * Mark games as locked for the current week.
     */
    public function locked(): static
    {
        return $this->state(fn (): array => [
            'games_locked' => true,
            'locked_datetime' => now(),
        ]);
    }

    /**
     * Mark games as unlocked for the current week.
     */
    public function unlocked(): static
    {
        return $this->state(fn (): array => [
            'games_locked' => false,
            'locked_datetime' => null,
        ]);
    }
}
