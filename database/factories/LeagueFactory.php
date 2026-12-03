<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\LeagueType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<League>
 */
class LeagueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'motto' => fake()->optional()->sentence(),
            'league_creator_id' => User::factory(),
            'league_type_id' => fn (): int => $this->resolveLeagueTypeId(1),
        ];
    }

    /**
     * Configure the league as a Standard league (type ID 1).
     */
    public function standard(): static
    {
        return $this->state(fn (): array => [
            'league_type_id' => $this->resolveLeagueTypeId(1),
        ]);
    }

    /**
     * Configure the league as a Survivor league (type ID 2).
     */
    public function survivor(): static
    {
        return $this->state(fn (): array => [
            'league_type_id' => $this->resolveLeagueTypeId(2),
        ]);
    }

    /**
     * Configure the league as a Weighted league (type ID 3).
     */
    public function weighted(): static
    {
        return $this->state(fn (): array => [
            'league_type_id' => $this->resolveLeagueTypeId(3),
        ]);
    }

    /**
     * Attach the league creator to the league_user pivot table after creating.
     */
    public function withCreatorAsMember(): static
    {
        return $this->afterCreating(function (League $league): void {
            $league->users()->syncWithoutDetaching([$league->league_creator_id]);
        });
    }

    /**
     * Attach newly created member users to the league.
     */
    public function withMembers(int $count = 3, bool $eliminated = false): static
    {
        return $this->afterCreating(function (League $league) use ($count, $eliminated): void {
            $users = User::factory()->count($count)->create();

            foreach ($users as $user) {
                $league->users()->attach($user->id, [
                    'survivor_eliminated' => $eliminated,
                ]);
            }
        });
    }

    private function resolveLeagueTypeId(int $typeId): int
    {
        if (LeagueType::query()->where('id', $typeId)->exists()) {
            return $typeId;
        }

        $factory = match ($typeId) {
            2 => LeagueType::factory()->survivor(),
            3 => LeagueType::factory()->weighted(),
            default => LeagueType::factory()->standard(),
        };

        return $factory->create()->id;
    }
}
