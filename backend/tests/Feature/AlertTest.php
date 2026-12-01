<?php

use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => Mail::fake());

function markAttendance(Family $family, string $date, array $present): void
{
    test()->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => $present])->assertCreated();
}

// --- Faltas seguidas ---

it('alerts when a member misses 3 meetings in a row and resolves when they come back', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(1)->create();
    [$present, $absent] = $family->members->values()->all();

    markAttendance($family, today()->subDays(14)->toDateString(), [$present->id]);
    markAttendance($family, today()->subDays(7)->toDateString(), [$present->id]);
    expect(Alert::count())->toBe(0);

    markAttendance($family, today()->toDateString(), [$present->id]);

    $alert = Alert::sole();
    expect($alert->type)->toBe(AlertType::AbsenceStreak)
        ->and($alert->member_id)->toBe($absent->id)
        ->and($alert->family_id)->toBe($family->id)
        ->and($alert->title)->toBe("{$absent->name} faltou 3 encontros seguidos")
        ->and($alert->resolved_at)->toBeNull();

    markAttendance($family, today()->toDateString(), [$present->id, $absent->id]);

    expect($alert->fresh()->resolved_at)->not->toBeNull();
});

it('updates the same alert while the absence streak grows', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(1)->create();
    [$present, $absent] = $family->members->values()->all();

    foreach ([21, 14, 7, 0] as $daysAgo) {
        markAttendance($family, today()->subDays($daysAgo)->toDateString(), [$present->id]);
    }

    expect(Alert::sole()->title)->toBe("{$absent->name} faltou 4 encontros seguidos");
});

// --- Risco de evasão e inatividade ---

it('alerts about families at risk or inactive and resolves after reactivation', function () {
    actingAsAdmin();
    $risk = Family::factory()->risk()->withMembers()->create();
    $inactive = Family::factory()->inactive()->withMembers()->create();
    Family::factory()->withMembers()->create();

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('unread', 2);

    expect(Alert::where('family_id', $risk->id)->sole()->type)->toBe(AlertType::FamilyRisk)
        ->and(Alert::where('family_id', $inactive->id)->sole()->type)->toBe(AlertType::FamilyInactive);

    $this->postJson("/api/families/{$inactive->id}/reactivate")->assertOk();

    expect(Alert::where('family_id', $inactive->id)->sole()->resolved_at)->not->toBeNull();
});

// --- Convites ---

it('warns only the coordination about invites pending for too long', function () {
    $pending = User::factory()->pending()->create(['invited_at' => now()->subDays(10)]);
    User::factory()->pending()->create(['invited_at' => now()->subDay()]);

    actingAsCoordinator();
    $this->getJson('/api/notifications')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'invite_pending')
        ->assertJsonPath('data.0.user_id', $pending->id);

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/notifications')->assertJsonCount(0, 'data');
});

it('tells the coordination when an invite is accepted', function () {
    $pending = User::factory()->pending()->create(['invited_at' => now()->subDays(10)]);
    actingAsCoordinator();
    $this->getJson('/api/notifications')->assertJsonCount(1, 'data');

    $this->postJson("/api/invites/{$pending->invite_token}", [
        'password' => 'senhaSegura1',
        'password_confirmation' => 'senhaSegura1',
    ])->assertOk();

    expect(Alert::where('type', AlertType::InvitePending)->sole()->resolved_at)->not->toBeNull()
        ->and(Alert::where('type', AlertType::InviteAccepted)->sole()->title)->toBe("{$pending->name} aceitou o convite");
});

// --- Leitura ---

it('keeps read status per user', function () {
    Family::factory()->risk()->withMembers()->create();
    Family::factory()->inactive()->withMembers()->create();
    $other = User::factory()->create();

    actingAsAdmin();
    $alerts = $this->getJson('/api/notifications')->json('data');

    $this->postJson("/api/notifications/{$alerts[0]['id']}/read")->assertOk()->assertJsonPath('unread', 1);
    $this->getJson('/api/notifications?status=unread')->assertJsonCount(1, 'data');
    expect(collect($this->getJson('/api/notifications')->json('data'))->firstWhere('id', $alerts[0]['id'])['is_read'])->toBeTrue();

    $this->postJson('/api/notifications/read-all')->assertOk();
    $this->getJson('/api/notifications/unread-count')->assertJsonPath('unread', 0);

    Sanctum::actingAs($other);
    $this->getJson('/api/notifications/unread-count')->assertJsonPath('unread', 2);
});

it('filters resolved notifications', function () {
    actingAsAdmin();
    $family = Family::factory()->risk()->withMembers()->create();
    $this->getJson('/api/notifications');
    $this->postJson("/api/families/{$family->id}/reactivate");

    $this->getJson('/api/notifications')->assertJsonCount(0, 'data');
    $this->getJson('/api/notifications?status=resolved')->assertJsonCount(1, 'data');
    $this->getJson('/api/notifications?status=all')->assertJsonCount(1, 'data');
});

it('does not let an admin read a coordination-only notification', function () {
    User::factory()->pending()->create(['invited_at' => now()->subDays(10)]);
    actingAsCoordinator();
    $alertId = $this->getJson('/api/notifications')->json('data.0.id');

    Sanctum::actingAs(User::factory()->create());
    $this->postJson("/api/notifications/{$alertId}/read")->assertNotFound();
});
