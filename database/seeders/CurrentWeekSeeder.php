<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CurrentWeekSeeder extends Seeder
{
    /**
     * Seed the initial current week record.
     */
    public function run(): void
    {
        $now = now();

        DB::table('current_week')->updateOrInsert(
            ['id' => 1],
            [
                'current_nfl_week' => '1',
                'previous_nfl_week' => null,
                'current_nfl_season' => 2026,
                'games_locked' => false,
                'locked_datetime' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        Cache::forget('currentWeek');
    }
}
