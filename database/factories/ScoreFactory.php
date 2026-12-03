<?php

namespace Database\Factories;

use App\Models\CurrentWeek;
use App\Models\Schedule;
use App\Models\Score;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Score>
 */
class ScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => function (): int {
                $schedule = $this->findUnscoredGame()
                    ?? Schedule::query()->noByes()->inRandomOrder()->first()
                    ?? Schedule::factory()->create();

                return $schedule->global_game_id;
            },
            'nfl_week' => fn (array $attributes): int => $this->resolveSchedule((int) $attributes['game_id'])->nfl_week,
            'away_team' => fn (array $attributes): string => $this->resolveSchedule((int) $attributes['game_id'])->away_team,
            'home_team' => fn (array $attributes): string => $this->resolveSchedule((int) $attributes['game_id'])->home_team,
            'away_score' => fake()->numberBetween(3, 38),
            'home_score' => fake()->numberBetween(3, 38),
            'winner' => function (array $attributes): ?string {
                $awayScore = $attributes['away_score'];
                $homeScore = $attributes['home_score'];

                if ($awayScore === null || $homeScore === null) {
                    return null;
                }

                if ($awayScore > $homeScore) {
                    return (string) $attributes['away_team'];
                }

                if ($homeScore > $awayScore) {
                    return (string) $attributes['home_team'];
                }

                return 'tie';
            },
        ];
    }

    /**
     * Associate the score with a specific scheduled game.
     */
    public function forGame(Schedule $schedule): static
    {
        return $this->state(fn (): array => $this->scheduleAttributes($schedule));
    }

    /**
     * Associate the score with an unscored game from a specific NFL week.
     */
    public function forWeek(int $week): static
    {
        return $this->state(fn (): array => $this->attributesForWeek($week));
    }

    /**
     * Associate the score with an unscored game from the current NFL week.
     */
    public function forCurrentWeek(): static
    {
        return $this->state(function (): array {
            $currentWeek = CurrentWeek::query()->first();
            $week = $currentWeek !== null ? (int) $currentWeek->current_nfl_week : 1;

            return $this->attributesForWeek($week);
        });
    }

    /**
     * Force the home team to win.
     */
    public function homeWin(?int $homeScore = null, ?int $awayScore = null): static
    {
        $away = $awayScore ?? fake()->numberBetween(3, 24);
        $home = $homeScore ?? fake()->numberBetween($away + 1, $away + 21);

        return $this->state(fn (array $attributes): array => [
            'away_score' => $away,
            'home_score' => $home,
            'winner' => $attributes['home_team'] ?? $this->resolveSchedule((int) $attributes['game_id'])->home_team,
        ]);
    }

    /**
     * Force the away team to win.
     */
    public function awayWin(?int $awayScore = null, ?int $homeScore = null): static
    {
        $home = $homeScore ?? fake()->numberBetween(3, 24);
        $away = $awayScore ?? fake()->numberBetween($home + 1, $home + 21);

        return $this->state(fn (array $attributes): array => [
            'away_score' => $away,
            'home_score' => $home,
            'winner' => $attributes['away_team'] ?? $this->resolveSchedule((int) $attributes['game_id'])->away_team,
        ]);
    }

    /**
     * Force a tie game.
     */
    public function tie(?int $score = null): static
    {
        $tiedScore = $score ?? fake()->numberBetween(10, 31);

        return $this->state(fn (): array => [
            'away_score' => $tiedScore,
            'home_score' => $tiedScore,
            'winner' => 'tie',
        ]);
    }

    /**
     * Represent an unplayed game with null scores and winner.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'away_score' => null,
            'home_score' => null,
            'winner' => null,
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function attributesForWeek(int $week): array
    {
        $schedule = $this->findUnscoredGame($week)
            ?? Schedule::factory()->forWeek($week)->create();

        return $this->scheduleAttributes($schedule);
    }

    /**
     * @return array<string, int|string>
     */
    private function scheduleAttributes(Schedule $schedule): array
    {
        return [
            'game_id' => $schedule->global_game_id,
            'nfl_week' => $schedule->nfl_week,
            'away_team' => $schedule->away_team,
            'home_team' => $schedule->home_team,
        ];
    }

    private function findUnscoredGame(?int $week = null): ?Schedule
    {
        return Schedule::query()
            ->noByes()
            ->when($week !== null, fn ($query) => $query->where('nfl_week', $week))
            ->whereNotIn('global_game_id', Score::query()->select('game_id'))
            ->orderBy('game_time')
            ->first();
    }

    private function resolveSchedule(int $globalGameId): Schedule
    {
        return Schedule::query()->where('global_game_id', $globalGameId)->first()
            ?? Schedule::factory()->create(['global_game_id' => $globalGameId]);
    }
}
