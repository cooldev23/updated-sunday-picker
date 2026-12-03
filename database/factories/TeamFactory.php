<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Cached list of NFL teams loaded from the JSON fixture.
     *
     * @var list<array<string, mixed>>|null
     */
    private static ?array $teamsData = null;

    /**
     * Sequential index used so repeated factory calls produce distinct NFL teams.
     */
    private static int $index = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $teams = self::loadTeams();
        $team = $teams[self::$index % count($teams)];
        self::$index++;

        return $this->mapTeamAttributes($team);
    }

    /**
     * Select a specific NFL team by its team key (e.g. "KC", "BUF").
     */
    public function forTeam(string $teamKey): static
    {
        $normalized = strtoupper($teamKey);

        foreach (self::loadTeams() as $team) {
            if (($team['team_key'] ?? '') === $normalized) {
                return $this->state(fn (): array => $this->mapTeamAttributes($team));
            }
        }

        throw new InvalidArgumentException("Unknown NFL team key [{$teamKey}].");
    }

    /**
     * Map raw fixture fields to database attributes.
     *
     * @param  array<string, mixed>  $team
     * @return array<string, mixed>
     */
    private function mapTeamAttributes(array $team): array
    {
        return [
            'team_key' => $team['team_key'],
            'conference' => $team['conference'],
            'division' => $team['division'],
            'fullname' => $team['fullname'],
            'bye_week' => $team['bye_week'],
            'global_team_id' => $team['global_team_id'],
            'logo_url' => $team['logo_url'] ?? null,
            'word_mark_url' => $team['word_mark_url'] ?? null,
            'primary_color' => $team['primary_color'],
            'secondary_color' => $team['secondary_color'],
            'tertiary_color' => $team['tertiary_color'] ?? null,
            'quaternary_color' => $team['quaternary_color'] ?? null,
        ];
    }

    /**
     * Load and cache all teams from the JSON fixture.
     *
     * @return list<array<string, mixed>>
     */
    public static function loadTeams(): array
    {
        if (self::$teamsData !== null) {
            return self::$teamsData;
        }

        $path = database_path('data/teams.json');

        if (! File::exists($path)) {
            throw new RuntimeException("Teams fixture not found at [{$path}].");
        }

        $decoded = json_decode(File::get($path), true);

        if (! is_array($decoded) || ! isset($decoded['teams']) || ! is_array($decoded['teams'])) {
            throw new RuntimeException("Invalid teams fixture format in [{$path}].");
        }

        /** @var list<array<string, mixed>> $teams */
        $teams = array_values(array_filter($decoded['teams'], 'is_array'));

        if ($teams === []) {
            throw new RuntimeException("No teams found in [{$path}].");
        }

        return self::$teamsData = $teams;
    }
}
