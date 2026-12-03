<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class TeamSeeder extends Seeder
{
    /**
     * Seed the 32 NFL teams from the JSON fixture.
     */
    public function run(): void
    {
        $path = database_path('data/teams.json');

        if (! File::exists($path)) {
            throw new RuntimeException("Teams fixture not found at [{$path}].");
        }

        $decoded = json_decode(File::get($path), true);

        if (! is_array($decoded) || ! isset($decoded['teams']) || ! is_array($decoded['teams'])) {
            throw new RuntimeException("Invalid teams fixture format in [{$path}].");
        }

        $now = now();

        foreach ($decoded['teams'] as $team) {
            if (! is_array($team)) {
                continue;
            }

            DB::table('teams')->updateOrInsert(
                ['global_team_id' => $team['global_team_id']],
                [
                    'team_key' => $team['team_key'],
                    'conference' => $team['conference'],
                    'division' => $team['division'],
                    'fullname' => $team['fullname'],
                    'bye_week' => $team['bye_week'],
                    'logo_url' => $team['logo_url'] ?? null,
                    'word_mark_url' => $team['word_mark_url'] ?? null,
                    'primary_color' => $team['primary_color'],
                    'secondary_color' => $team['secondary_color'],
                    'tertiary_color' => $team['tertiary_color'] ?? null,
                    'quaternary_color' => $team['quaternary_color'] ?? null,
                    'created_at' => $team['created_at'] ?? $now,
                    'updated_at' => $team['updated_at'] ?? $now,
                ],
            );
        }
    }
}
