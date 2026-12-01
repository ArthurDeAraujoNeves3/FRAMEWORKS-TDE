<?php

namespace Database\Factories;

use App\Enums\Education;
use App\Enums\Relationship;
use App\Models\Family;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'name' => fake()->name(),
            'relationship' => fake()->randomElement([Relationship::Son, Relationship::Daughter, Relationship::Spouse])->value,
            'birth_date' => fake()->dateTimeBetween('-40 years', '-6 years')->format('Y-m-d'),
            'cpf' => null,
            'phone' => null,
            'education' => fake()->randomElement(Education::values()),
            'is_responsible' => false,
            'participates' => true,
        ];
    }

    public function responsible(): static
    {
        return $this->state(fn () => [
            'relationship' => Relationship::Responsible->value,
            'birth_date' => fake()->dateTimeBetween('-60 years', '-25 years')->format('Y-m-d'),
            'cpf' => self::fakeCpf(),
            'phone' => '889'.fake()->numerify('########'),
            'is_responsible' => true,
        ]);
    }

    /**
     * Gera um CPF válido (somente dígitos).
     */
    public static function fakeCpf(): string
    {
        $digits = array_map(fn () => random_int(0, 9), range(1, 9));

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += $digits[$i] * (($t + 1) - $i);
            }
            $digits[] = ((10 * $sum) % 11) % 10;
        }

        return implode('', $digits);
    }
}
