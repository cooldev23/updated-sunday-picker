<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ScheduleSeeder extends Seeder
{
    /**
     * Seed the NFL season schedule (including BYE rows) from the JSON fixture.
     */
    public function run(): void
    {
        $path = database_path('data/schedules.json');

        if (! File::exists($path)) {
            throw new RuntimeException("Schedules fixture not found at [{$path}].");
        }

        $decoded = json_decode(File::get($path), true);

        if (! is_array($decoded) || ! isset($decoded['schedules']) || ! is_array($decoded['schedules'])) {
            throw new RuntimeException("Invalid schedules fixture format in [{$path}].");
        }

        $now = now();
        $rows = [];

        foreach ($decoded['schedules'] as $game) {
            if (! is_array($game)) {
                continue;
            }

            $rows[] = [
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
                'created_at' => $game['created_at'] ?? $now,
                'updated_at' => $game['updated_at'] ?? $now,
            ];
        }

        if ($rows === []) {
            return;
        }

        $nflYear = $rows[0]['nfl_year'];

        if (DB::table('schedules')->where('nfl_year', $nflYear)->exists()) {
            return;
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('schedules')->insert($chunk);
        }
    }
}
