<?php

namespace Database\Factories;

use App\Enums\City;
use App\Enums\Position;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'position' => fake()->randomElement([Position::SocialWorker, Position::SocialEducator]),
            'unit' => fake()->randomElement(City::cases()),
            'status' => UserStatus::Active,
            'last_login_at' => fake()->dateTimeBetween('-30 days'),
            'remember_token' => Str::random(10),
        ];
    }

    public function coordinator(): static
    {
        return $this->state(fn () => ['position' => Position::GeneralCoordination]);
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'password' => null,
            'status' => UserStatus::Pending,
            'invite_token' => Str::random(64),
            'invited_at' => now(),
            'last_login_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Inactive]);
    }
}
