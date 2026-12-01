<?php

use App\Enums\FamilyStatus;
use App\Models\Family;
use App\Models\Member;
use Database\Factories\MemberFactory;

function familyPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'cep' => '63100-000',
        'city' => 'Crato',
        'street' => 'Rua José Carvalho',
        'number' => '215',
        'neighborhood' => 'Seminário',
        'reference' => 'Próximo à escola',
        'responsible' => [
            'name' => 'Raimundo Bezerra da Silva',
            'cpf' => MemberFactory::fakeCpf(),
            'birth_date' => '1980-04-12',
            'phone' => '(88) 9 9123-4567',
        ],
        'members' => [
            ['name' => 'Maria Bezerra da Silva', 'relationship' => 'Cônjuge', 'birth_date' => '1984-02-01'],
            ['name' => 'João Pedro Bezerra', 'relationship' => 'Filho', 'birth_date' => '2014-07-20', 'education' => 'Ensino fundamental'],
        ],
    ], $overrides);
}

it('lists families with status counts', function () {
    actingAsAdmin();
    Family::factory()->count(3)->withMembers()->create();
    Family::factory()->risk()->withMembers()->create();
    Family::factory()->inactive()->withMembers()->create();

    $this->getJson('/api/families')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('counts', ['all' => 5, 'active' => 3, 'risk' => 1, 'inactive' => 1])
        ->assertJsonStructure(['data' => [['id', 'code', 'name', 'status', 'members_count', 'responsible' => ['name']]], 'meta' => ['total']]);
});

it('filters families by status and search term', function () {
    actingAsAdmin();
    Family::factory()->withMembers()->create(['name' => 'Família Marcondes']);
    Family::factory()->risk()->withMembers()->create(['name' => 'Família Lima']);

    $this->getJson('/api/families?status=risk')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Família Lima');
    $this->getJson('/api/families?search=marcon')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Família Marcondes');
});

it('creates a family with responsible and members', function () {
    actingAsAdmin();

    $response = $this->postJson('/api/families', familyPayload())->assertCreated();

    $response->assertJsonPath('data.name', 'Família Silva')
        ->assertJsonPath('data.cep', '63100000')
        ->assertJsonPath('data.status', 'active')
        ->assertJsonCount(3, 'data.members')
        ->assertJsonPath('data.members.0.is_responsible', true)
        ->assertJsonPath('data.members.0.phone', '88991234567');

    expect(Family::first()->code)->toMatch('/^\d{5}$/');
});

it('validates the family payload', function () {
    actingAsAdmin();

    $this->postJson('/api/families', familyPayload(['city' => 'Fortaleza', 'responsible' => ['cpf' => '111.111.111-11']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['city', 'responsible.cpf']);
});

it('updates a family syncing its members', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(2)->create();
    [$keep, $remove] = $family->members()->where('is_responsible', false)->get();

    $payload = familyPayload([
        'name' => 'Família Nova',
        'members' => [
            ['id' => $keep->id, 'name' => 'Nome Atualizado', 'relationship' => 'Filha', 'birth_date' => '2010-01-01'],
            ['name' => 'Novo Membro', 'relationship' => 'Neto(a)', 'birth_date' => '2020-01-01'],
        ],
    ]);
    $payload['members'] = array_slice($payload['members'], 0, 2);

    $this->putJson("/api/families/{$family->id}", $payload)->assertOk()->assertJsonPath('data.name', 'Família Nova');

    expect(Member::find($remove->id))->toBeNull()
        ->and($keep->fresh()->name)->toBe('Nome Atualizado')
        ->and($family->members()->count())->toBe(3);
});

it('deletes a family', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers()->create();

    $this->deleteJson("/api/families/{$family->id}")->assertNoContent();

    expect(Family::count())->toBe(0)->and(Member::count())->toBe(0);
});

it('reactivates an inactive family', function () {
    actingAsAdmin();
    $family = Family::factory()->inactive()->withMembers()->create();
    expect($family->status)->toBe(FamilyStatus::Inactive);

    $this->postJson("/api/families/{$family->id}/reactivate")->assertOk()->assertJsonPath('data.status', 'active');
});

it('computes status from days without activity', function (int $days, FamilyStatus $expected) {
    expect(FamilyStatus::fromLastActivity(now()->subDays($days)))->toBe($expected);
})->with([
    [0, FamilyStatus::Active],
    [59, FamilyStatus::Active],
    [60, FamilyStatus::Risk],
    [179, FamilyStatus::Risk],
    [180, FamilyStatus::Inactive],
]);
