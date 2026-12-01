<?php

use App\Models\Family;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

function attend(Family $family, string $date, array $present): void
{
    test()->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => $present])->assertCreated();
}

it('returns the home page indicators for the last 12 months by default', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(1)->create(['city' => 'Crato']);
    Family::factory()->risk()->withMembers()->create(['city' => 'Orós']);
    Family::factory()->inactive()->withMembers()->create(['city' => 'Orós']);
    [$first] = $family->members->values()->all();

    attend($family, today()->toDateString(), [$first->id]);

    $data = $this->getJson('/api/insights')->assertOk()->json('data');

    expect($data['kpis'])->toMatchArray([
        'families_total' => 3,
        'active_families' => 1,
        'presences' => 1,
        'rate' => 50,
        'meetings' => 1,
        'open_alerts' => 2,
    ])
        ->and($data['period']['months'])->toBe(12)
        ->and($data['filters'])->toMatchArray(['to' => today()->format('Y-m'), 'city' => null, 'status' => null])
        ->and($data['status'])->toBe(['active' => 1, 'risk' => 1, 'inactive' => 1])
        ->and($data['monthly'])->toHaveCount(12)
        ->and(end($data['monthly']))->toMatchArray(['month' => today()->format('Y-m'), 'presences' => 1, 'absences' => 1, 'rate' => 50])
        ->and($data['cities'][0])->toMatchArray(['city' => 'Orós', 'total' => 2, 'risk' => 1, 'inactive' => 1])
        ->and($data['age_bands'])->toHaveCount(6)
        ->and(collect($data['age_bands'])->sum('presences'))->toBe(1)
        ->and($data['weekdays'])->toHaveCount(7)
        ->and($data['attention'])->toHaveCount(2)
        ->and($data['attention'][0]['status'])->toBe('risk');
});

it('filters by period and compares with the previous period of the same length', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(1)->create();
    [$first, $second] = $family->members->values()->all();
    $thisMonth = today()->startOfMonth();

    attend($family, $thisMonth->copy()->subMonths(4)->addDays(2)->toDateString(), [$first->id, $second->id]); // período anterior
    attend($family, $thisMonth->copy()->subMonth()->addDays(2)->toDateString(), [$first->id]); // período atual

    $from = $thisMonth->copy()->subMonths(2)->format('Y-m');
    $data = $this->getJson("/api/insights?from={$from}")->assertOk()->json('data');

    expect($data['period']['months'])->toBe(3)
        ->and($data['monthly'])->toHaveCount(3)
        ->and($data['kpis'])->toMatchArray([
            'presences' => 1,
            'rate' => 50,
            'presences_previous' => 2,
            'rate_previous' => 100,
        ]);
});

it('filters by city and family status', function () {
    actingAsAdmin();
    $crato = Family::factory()->withMembers(1)->create(['city' => 'Crato']);
    $oros = Family::factory()->withMembers(1)->create(['city' => 'Orós']);
    Family::factory()->risk()->withMembers()->create(['city' => 'Orós']);
    attend($crato, today()->toDateString(), $crato->members->pluck('id')->all());
    attend($oros, today()->toDateString(), []);

    $data = $this->getJson('/api/insights?city=Orós')->assertOk()->json('data');
    expect($data['kpis'])->toMatchArray(['families_total' => 2, 'presences' => 0, 'rate' => 0, 'open_alerts' => 1])
        ->and($data['cities'])->toHaveCount(4)
        ->and(collect($data['cities'])->firstWhere('city', 'Crato')['total'])->toBe(0);

    $data = $this->getJson('/api/insights?status=risk')->assertOk()->json('data');
    expect($data['kpis']['families_total'])->toBe(1)
        ->and($data['status'])->toBe(['active' => 0, 'risk' => 1, 'inactive' => 0]);
});

it('validates the period', function () {
    actingAsAdmin();

    $this->getJson('/api/insights?from=2026-10&to=2026-01')->assertUnprocessable()->assertJsonValidationErrors('from');
    $this->getJson('/api/insights?from=2020-01&to=2026-01')->assertUnprocessable()->assertJsonValidationErrors('from');
    $this->getJson('/api/insights?city=Fortaleza')->assertUnprocessable()->assertJsonValidationErrors('city');
});

it('handles a system with no data', function () {
    actingAsAdmin();

    $data = $this->getJson('/api/insights')->assertOk()->json('data');

    expect($data['kpis']['rate'])->toBeNull()
        ->and($data['attention'])->toBe([])
        ->and(collect($data['monthly'])->sum('presences'))->toBe(0);
});
