<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LeagueTypeSeeder extends Seeder
{
    /**
     * Seed the application's fixed league types.
     *
     * IDs 1, 2, and 3 are referenced directly throughout league scoring and pick logic.
     */
    public function run(): void
    {
        $now = now();

        $leagueTypes = [
            [
                'id' => 1,
                'name' => 'Standard',
                'description' => 'Pick the winner of every NFL game each week. Most correct picks wins the week, with Monday Night Football total points as the tiebreaker.',
            ],
            [
                'id' => 2,
                'name' => 'Survivor',
                'description' => 'Pick one winning team each week. If your selected team loses, you are eliminated from the league.',
            ],
            [
                'id' => 3,
                'name' => 'Weighted',
                'description' => 'Pick every game and assign unique confidence weights to each matchup. Earn points equal to the weight of each correct pick.',
            ],
        ];

        foreach ($leagueTypes as $type) {
            DB::table('league_types')->updateOrInsert(
                ['id' => $type['id']],
                [
                    'name' => $type['name'],
                    'description' => $type['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }
}
