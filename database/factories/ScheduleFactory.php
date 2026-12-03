<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Cached schedule rows loaded from the JSON fixture.
     *
     * @var list<array<string, mixed>>|null
     */
    private static ?array $schedulesData = null;

    /**
     * Sequential index across all non-BYE games.
     */
    private static int $gameIndex = 0;

    /**
     * Per-week sequential index across non-BYE games.
     *
     * @var array<int, int>
     */
    private static array $weekIndices = [];

    /**
     * Sequential index across BYE rows.
     */
    private static int $byeIndex = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $games = self::nonByeGames();
        $game = $games[self::$gameIndex % count($games)];
        self::$gameIndex++;

        return $this->mapScheduleAttributes($game);
    }

    /**
     * Configure model callbacks so referenced Team records exist automatically.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Schedule $schedule): void {
            if ($schedule->away_team === 'BYE') {
                $this->ensureTeamExistsByKey($schedule->home_team);

                return;
            }

            if ($schedule->global_home_team_id !== null) {
                $this->ensureTeamExistsByGlobalId($schedule->global_home_team_id, $schedule->home_team);
            }

            if ($schedule->global_away_team_id !== null) {
                $this->ensureTeamExistsByGlobalId($schedule->global_away_team_id, $schedule->away_team);
            }
        });
    }

    /**
     * Select a real non-BYE game from a specific NFL week (1-18).
     */
    public function forWeek(int $week): static
    {
        $weekGames = array_values(array_filter(
            self::nonByeGames(),
            static fn (array $game): bool => (int) ($game['nfl_week'] ?? 0) === $week,
        ));

        if ($weekGames === []) {
            throw new InvalidArgumentException("No scheduled games found for NFL week [{$week}].");
        }

        return $this->state(function () use ($week, $weekGames): array {
            $offset = self::$weekIndices[$week] ?? 0;
            self::$weekIndices[$week] = $offset + 1;

            return $this->mapScheduleAttributes($weekGames[$offset % count($weekGames)]);
        });
    }

    /**
     * Select the latest game of the given NFL week (Monday Night Football / tiebreaker game).
     */
    public function mondayNight(int $week = 1): static
    {
        $weekGames = array_values(array_filter(
            self::nonByeGames(),
            static fn (array $game): bool => (int) ($game['nfl_week'] ?? 0) === $week,
        ));

        if ($weekGames === []) {
            throw new InvalidArgumentException("No scheduled games found for NFL week [{$week}].");
        }

        usort(
            $weekGames,
            static fn (array $a, array $b): int => strcmp((string) ($a['game_time'] ?? ''), (string) ($b['game_time'] ?? '')),
        );

        $latestGame = $weekGames[count($weekGames) - 1];

        return $this->state(fn (): array => $this->mapScheduleAttributes($latestGame));
    }

    /**
     * Create a BYE week schedule row matching the application's BYE convention.
     */
    public function bye(?string $teamKey = null, ?int $week = null): static
    {
        return $this->state(function () use ($teamKey, $week): array {
            $byeRows = self::byeRows();

            if ($teamKey !== null || $week !== null) {
                $normalizedKey = $teamKey !== null ? strtoupper($teamKey) : null;

                foreach ($byeRows as $row) {
                    $matchesTeam = $normalizedKey === null || ($row['home_team'] ?? '') === $normalizedKey;
                    $matchesWeek = $week === null || (int) ($row['nfl_week'] ?? 0) === $week;

                    if ($matchesTeam && $matchesWeek) {
                        return $this->mapScheduleAttributes($row);
                    }
                }

                $firstRow = $byeRows[0];

                return [
                    'nfl_year' => $firstRow['nfl_year'],
                    'nfl_week' => $week ?? $firstRow['nfl_week'],
                    'home_team' => $normalizedKey ?? $firstRow['home_team'],
                    'away_team' => 'BYE',
                    'global_game_id' => 0,
                    'global_away_team_id' => null,
                    'global_home_team_id' => null,
                    'game_time' => null,
                    'channel' => null,
                    'stadium_name' => null,
                    'city' => null,
                    'state' => null,
                    'playing_surface' => null,
                    'stadium_type' => null,
                ];
            }

            $byeRow = $byeRows[self::$byeIndex % count($byeRows)];
            self::$byeIndex++;

            return $this->mapScheduleAttributes($byeRow);
        });
    }

    /**
     * Override the home and away teams with explicit Team models.
     */
    public function withTeams(Team $homeTeam, Team $awayTeam): static
    {
        return $this->state(fn (): array => [
            'home_team' => $homeTeam->team_key,
            'away_team' => $awayTeam->team_key,
            'global_home_team_id' => $homeTeam->global_team_id,
            'global_away_team_id' => $awayTeam->global_team_id,
        ]);
    }

    /**
     * Map raw schedule fixture fields to database attributes.
     *
     * @param  array<string, mixed>  $game
     * @return array<string, mixed>
     */
    private function mapScheduleAttributes(array $game): array
    {
        return [
            'nfl_year' => $game['nfl_year'],
            'nfl_week' => $game['nfl_week'],
            'home_team' => $game['home_team'],
            'away_team' => $game['away_team'],
            'global_game_id' => $game['global_game_id'],
            'global_away_team_id' => $game['global_away_team_id'] ?? null,
            'global_home_team_id' => $game['global_home_team_id'] ?? null,
            'game_time' => $game['game_time'] ?? null,
            'channel' => $game['channel'] ?? null,
            'stadium_name' => $game['stadium_name'] ?? null,
            'city' => $game['city'] ?? null,
            'state' => $game['state'] ?? null,
            'playing_surface' => $game['playing_surface'] ?? null,
            'stadium_type' => $game['stadium_type'] ?? null,
        ];
    }

    private function ensureTeamExistsByGlobalId(int $globalTeamId, string $teamKey): void
    {
        if (Team::query()->where('global_team_id', $globalTeamId)->exists()) {
            return;
        }

        $this->createTeamIfKnown($teamKey);
    }

    private function ensureTeamExistsByKey(string $teamKey): void
    {
        if (Team::query()->where('team_key', $teamKey)->exists()) {
            return;
        }

        $this->createTeamIfKnown($teamKey);
    }

    private function createTeamIfKnown(string $teamKey): void
    {
        $normalized = strtoupper($teamKey);

        foreach (TeamFactory::loadTeams() as $team) {
            if (($team['team_key'] ?? '') === $normalized) {
                Team::factory()->forTeam($normalized)->create();

                return;
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function nonByeGames(): array
    {
        return array_values(array_filter(
            self::loadSchedules(),
            static fn (array $game): bool => ($game['away_team'] ?? '') !== 'BYE',
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function byeRows(): array
    {
        return array_values(array_filter(
            self::loadSchedules(),
            static fn (array $game): bool => ($game['away_team'] ?? '') === 'BYE',
        ));
    }

    /**
     * Load and cache all schedule rows from the JSON fixture.
     *
     * @return list<array<string, mixed>>
     */
    public static function loadSchedules(): array
    {
        if (self::$schedulesData !== null) {
            return self::$schedulesData;
        }

        $path = database_path('data/schedules.json');

        if (! File::exists($path)) {
            throw new RuntimeException("Schedules fixture not found at [{$path}].");
        }

        $decoded = json_decode(File::get($path), true);

        if (! is_array($decoded) || ! isset($decoded['schedules']) || ! is_array($decoded['schedules'])) {
            throw new RuntimeException("Invalid schedules fixture format in [{$path}].");
        }

        /** @var list<array<string, mixed>> $schedules */
        $schedules = array_values(array_filter($decoded['schedules'], 'is_array'));

        if ($schedules === []) {
            throw new RuntimeException("No schedules found in [{$path}].");
        }

        return self::$schedulesData = $schedules;
    }
}
