<?php

namespace Database\Seeders;

use App\Models\CurrentWeek;
use App\Models\League;
use App\Models\Schedule;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CurrentWeekSeeder;
use Database\Seeders\LeagueTypeSeeder;
use Database\Seeders\ScheduleSeeder;
use Database\Seeders\TeamSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            LeagueTypeSeeder::class,
            TeamSeeder::class,
            ScheduleSeeder::class,
            CurrentWeekSeeder::class,
        ]);

        User::factory(5)
            ->has(
                League::factory(2)
            )
            ->create();

        // non-BYE games in the current week:
        $currentWeek = (int) (CurrentWeek::query()->first()?->current_nfl_week ?? 1);

        Schedule::query()
            ->where('nfl_week', $currentWeek)
            ->noByes()
            ->get()
            ->each(fn(Schedule $game) => Score::factory()->forGame($game)->create());
    }
}
