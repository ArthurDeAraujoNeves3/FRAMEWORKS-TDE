<?php

namespace Database\Seeders;

use App\Enums\City;
use App\Enums\Position;
use App\Enums\Relationship;
use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\MemberFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dados de demonstração para desenvolvimento local (baseados no Figma).
 */
class DemoSeeder extends Seeder
{
    /** Dias da semana com encontros: segunda, quarta e sexta. */
    private const MEETING_DAYS = [1, 3, 5];

    public function run(): void
    {
        $this->seedAdmins();

        $families = [
            ['Família Marcondes', 'Ana Marcondes', City::Crato, 'Centro', 'Rua São Pedro', '120', 3, 0],
            ['Família Morais', 'José Morais', City::Crato, 'Pimenta', 'Av. Castelo Branco', '450', 2, 2],
            ['Família Nascimento', 'Francisco Nascimento', City::Barbalha, 'Alto da Alegria', 'Rua do Cruzeiro', '32', 4, 1],
            ['Família Lima', 'Marcos Lima', City::Oros, 'Centro', 'Rua Padre Cícero', '890', 2, 75],
            ['Família Silva', 'Antônia Silva', City::Quitaius, 'Sítio Malhada', 'Rua Doze de Outubro', '15', 1, 240],
            ['Família Bezerra', 'Raimundo Bezerra', City::Crato, 'Seminário', 'Rua José Carvalho', '215', 5, 3],
        ];

        foreach ($families as [$name, $responsible, $city, $neighborhood, $street, $number, $members, $daysSinceLast]) {
            $family = Family::factory()->create(compact('name', 'city', 'neighborhood', 'street', 'number'));
            $this->addMembers($family, $responsible, $members);
            $this->seedAttendances($family, $daysSinceLast);
        }

        $silvaLima = Family::factory()->create(['name' => 'Família Silva Lima', 'city' => City::Crato, 'neighborhood' => 'Centro']);
        Member::factory()->for($silvaLima)->responsible()->create(['name' => 'Marcos da Silva Lima']);
        Member::factory()->for($silvaLima)->create(['name' => 'Moisés da Silva Lima', 'relationship' => Relationship::Son->value]);
        Member::factory()->for($silvaLima)->create(['name' => 'Márcia da Silva Lima', 'relationship' => Relationship::Spouse->value]);
        $this->seedAttendances($silvaLima, 0);

        Family::factory()->count(14)->create()->each(function (Family $family) {
            $this->addMembers($family, fake()->firstName().' '.str_replace('Família ', '', $family->name), fake()->numberBetween(1, 4));
            $this->seedAttendances($family, fake()->randomElement([0, 1, 2, 4, 6, 70, 200]));
        });
    }

    private function seedAdmins(): void
    {
        User::factory()->create(['name' => 'Maria Fernanda Alves', 'email' => 'maria.alves@bloom.org.br', 'position' => Position::SocialWorker, 'unit' => City::Barbalha]);
        User::factory()->create(['name' => 'José Wellington Souza', 'email' => 'jose.souza@bloom.org.br', 'position' => Position::SocialEducator, 'unit' => City::Oros]);
        User::factory()->pending()->create(['name' => 'Larissa Bezerra', 'email' => 'larissa.bezerra@bloom.org.br', 'position' => Position::SocialEducator, 'unit' => City::Quitaius]);
        User::factory()->inactive()->create(['name' => 'Paulo Henrique Rocha', 'email' => 'paulo.rocha@bloom.org.br', 'position' => Position::SocialWorker, 'unit' => City::Crato]);
    }

    private function addMembers(Family $family, string $responsible, int $count): void
    {
        Member::factory()->for($family)->responsible()->create(['name' => $responsible, 'cpf' => MemberFactory::fakeCpf()]);
        Member::factory()->count($count)->for($family)->create();
    }

    /**
     * Gera encontros (seg/qua/sex) nos 4 meses anteriores à última presença.
     */
    private function seedAttendances(Family $family, int $daysSinceLast): void
    {
        $last = CarbonImmutable::today()->subDays($daysSinceLast);
        $memberIds = $family->members()->pluck('id');
        $date = $last->subMonths(4);

        $family->forceFill(['created_at' => $date->subDays(10)])->save();

        while ($date->lessThanOrEqualTo($last)) {
            if (in_array($date->dayOfWeekIso, self::MEETING_DAYS, true)) {
                $attendanceId = DB::table('attendances')->insertGetId([
                    'family_id' => $family->id,
                    'date' => $date->toDateString(),
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                DB::table('attendance_member')->insert($memberIds->map(fn ($id) => [
                    'attendance_id' => $attendanceId,
                    'member_id' => $id,
                    'present' => fake()->boolean(88),
                ])->all());
            }
            $date = $date->addDay();
        }

        $lastAttendance = $family->attendances()->max('date');
        $family->forceFill([
            'last_attendance_on' => $lastAttendance,
            'last_activity_on' => $lastAttendance ?? $family->created_at,
        ])->save();
    }
}
