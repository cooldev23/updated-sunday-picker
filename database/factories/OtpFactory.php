<?php

namespace Database\Factories;

use App\Models\League;
use App\Models\Otp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Otp>
 */
class OtpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email_address' => fake()->safeEmail(),
            'code' => Str::random(32),
            'expiration' => now()->addDay(),
            'league_id' => League::factory(),
        ];
    }

    /**
     * Mark the OTP as expired.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expiration' => now()->subDay(),
        ]);
    }

    /**
     * Associate the OTP with a specific league.
     */
    public function forLeague(League $league): static
    {
        return $this->state(fn (): array => [
            'league_id' => $league->id,
        ]);
    }
}
