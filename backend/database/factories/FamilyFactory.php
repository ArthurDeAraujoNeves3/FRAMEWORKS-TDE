<?php

namespace Database\Factories;

use App\Enums\City;
use App\Models\Family;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Família '.fake()->lastName(),
            'cep' => '63'.fake()->numerify('######'),
            'city' => fake()->randomElement(City::cases()),
            'street' => fake()->streetName(),
            'number' => (string) fake()->buildingNumber(),
            'neighborhood' => fake()->randomElement(['Centro', 'Pimenta', 'Seminário', 'Alto da Alegria', 'Pirajá', 'Triângulo', 'Salesianos']),
            'reference' => null,
            'last_activity_on' => now()->subDays(fake()->numberBetween(0, 30)),
        ];
    }

    /**
     * Família com responsável e mais N membros.
     */
    public function withMembers(int $count = 2): static
    {
        return $this->afterCreating(function (Family $family) use ($count) {
            Member::factory()->for($family)->responsible()->create([
                'name' => fake()->firstName().' '.str_replace('Família ', '', $family->name),
            ]);
            Member::factory()->count($count)->for($family)->create();
        });
    }

    public function risk(): static
    {
        return $this->state(fn () => ['last_activity_on' => now()->subDays(90), 'last_attendance_on' => now()->subDays(90)]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['last_activity_on' => now()->subDays(400), 'last_attendance_on' => now()->subDays(400)]);
    }
}
