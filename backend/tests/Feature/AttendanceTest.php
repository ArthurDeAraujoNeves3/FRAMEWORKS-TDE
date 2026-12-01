<?php

use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function familyWithThreeMembers(): Family
{
    return Family::factory()->inactive()->withMembers(2)->create();
}

it('records attendance and updates the family dates', function () {
    $admin = actingAsAdmin();
    $family = familyWithThreeMembers();
    $ids = $family->members->pluck('id');

    $this->postJson("/api/families/{$family->id}/attendance", [
        'date' => today()->toDateString(),
        'present' => [$ids[0], $ids[1]],
        'note' => 'Um membro faltou por motivo de saúde',
    ])->assertCreated()->assertJsonPath('data.present_count', 2)->assertJsonPath('data.members_count', 3);

    $family->refresh();
    expect($family->last_attendance_on->isToday())->toBeTrue()
        ->and($family->status->value)->toBe('active')
        ->and($family->attendances()->first()->user_id)->toBe($admin->id);
});

it('updates an existing attendance on the same date', function () {
    actingAsAdmin();
    $family = familyWithThreeMembers();
    $ids = $family->members->pluck('id');
    $date = today()->toDateString();

    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => [$ids[0]]]);
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => $ids->all()])
        ->assertJsonPath('data.present_count', 3);

    expect($family->attendances()->count())->toBe(1);

    $this->getJson("/api/families/{$family->id}/attendance?date={$date}")
        ->assertJsonCount(3, 'data.present');
});

it('rejects members from another family and future dates', function () {
    actingAsAdmin();
    $family = familyWithThreeMembers();
    $other = Member::factory()->create();

    $this->postJson("/api/families/{$family->id}/attendance", [
        'date' => today()->addDay()->toDateString(),
        'present' => [$other->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['date', 'present.0']);
});

it('returns dashboard numbers', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(1)->create();
    Family::factory()->risk()->withMembers()->create();
    Family::factory()->inactive()->withMembers()->create();

    $this->postJson("/api/families/{$family->id}/attendance", ['date' => today()->toDateString(), 'present' => $family->members->pluck('id')->all()]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.active_families', 1)
        ->assertJsonPath('data.risk_families', 1)
        ->assertJsonPath('data.inactive_families', 1)
        ->assertJsonPath('data.presences_this_month', 2);
});

it('shows the public family page by token without login', function () {
    $family = Family::factory()->withMembers(2)->create(['name' => 'Família Silva Lima']);
    [$a, $b, $c] = $family->members->pluck('id')->all();
    $month = today()->startOfMonth();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $month->toDateString(), 'present' => [$a, $b, $c]]);
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $month->addDay()->min(today())->toDateString(), 'present' => [$a, $b]]);
    app('auth')->forgetGuards();

    $response = $this->getJson("/api/public/families/{$family->public_token}?month=".$month->format('Y-m'))->assertOk();

    $response->assertJsonPath('data.family.name', 'Família Silva Lima')
        ->assertJsonPath('data.summary.members_count', 3)
        ->assertJsonMissingPath('data.family.id');

    $members = collect($response->json('data.members'))->keyBy('id');
    if (! $month->isToday()) {
        expect($members[$c]['absences'])->toBe(1)->and($members[$c]['rate'])->toBe(50);
    }
    expect($members[$a]['rate'])->toBe(100);
});

it('returns 404 for an unknown public token', function () {
    $this->getJson('/api/public/families/token-invalido')->assertNotFound();
});

it('lists families with who attended the latest meeting', function () {
    actingAsAdmin();
    $family = familyWithThreeMembers();
    $ids = $family->members->pluck('id');

    $this->postJson("/api/families/{$family->id}/attendance", ['date' => today()->subWeek()->toDateString(), 'present' => $ids->all()]);
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => today()->toDateString(), 'present' => [$ids[0]]]);

    $response = $this->getJson('/api/families?with_attendance=1')->assertOk();

    $summary = $response->json('data.0.last_attendance');
    expect($summary['date'])->toBe(today()->toDateString())
        ->and($summary['present'])->toBe(1)
        ->and($summary['total'])->toBe(3)
        ->and(collect($summary['members'])->firstWhere('id', $ids[0])['present'])->toBeTrue();

    $this->getJson('/api/families')->assertJsonMissingPath('data.0.last_attendance');
});
