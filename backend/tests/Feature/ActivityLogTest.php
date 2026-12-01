<?php

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Family;
use App\Models\User;
use Database\Factories\MemberFactory;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

function inviteAdminPayload(array $overrides = []): array
{
    return [
        'name' => 'Larissa Bezerra',
        'email' => 'larissa@bloom.org.br',
        'position' => 'Educador social',
        'unit' => 'Quitaiús',
        ...$overrides,
    ];
}

// --- Contas de administrador ---

it('records who invited a new admin', function () {
    $coordinator = actingAsCoordinator();

    $this->postJson('/api/admins', inviteAdminPayload())->assertCreated();

    $log = ActivityLog::sole();
    expect($log->action)->toBe(ActivityAction::Invited)
        ->and($log->subject_type)->toBe('account')
        ->and($log->subject_detail)->toBe('larissa@bloom.org.br')
        ->and($log->actor_id)->toBe($coordinator->id)
        ->and($log->actor_name)->toBe($coordinator->name);
});

it('records only the account fields that changed', function () {
    actingAsCoordinator();
    $admin = User::factory()->create(['name' => 'Ana Souza', 'unit' => 'Crato', 'position' => 'Educador social']);

    $this->putJson("/api/admins/{$admin->id}", [
        'name' => 'Ana Souza Lima',
        'email' => $admin->email,
        'position' => 'Educador social',
        'unit' => 'Orós',
    ])->assertOk();

    expect(ActivityLog::sole()->changes)->toBe([
        'name' => ['from' => 'Ana Souza', 'to' => 'Ana Souza Lima'],
        'unit' => ['from' => 'Crato', 'to' => 'Orós'],
    ]);
});

it('does not record an account update that changes nothing', function () {
    actingAsCoordinator();
    $admin = User::factory()->create();

    $this->putJson("/api/admins/{$admin->id}", [
        'name' => $admin->name,
        'email' => $admin->email,
        'position' => $admin->position->value,
        'unit' => $admin->unit->value,
    ])->assertOk();

    expect(ActivityLog::count())->toBe(0);
});

it('records deactivation, reactivation, resent and accepted invites', function () {
    actingAsCoordinator();
    $active = User::factory()->create();
    $pending = User::factory()->pending()->create();

    $this->postJson("/api/admins/{$active->id}/deactivate")->assertOk();
    $this->postJson("/api/admins/{$active->id}/activate")->assertOk();
    $this->postJson("/api/admins/{$pending->id}/resend-invite")->assertOk();
    $this->postJson('/api/invites/'.$pending->fresh()->invite_token, [
        'password' => 'senhaSegura1',
        'password_confirmation' => 'senhaSegura1',
    ])->assertOk();

    expect(ActivityLog::orderBy('id')->pluck('action')->all())->toBe([
        ActivityAction::Deactivated,
        ActivityAction::Activated,
        ActivityAction::InviteResent,
        ActivityAction::InviteAccepted,
    ]);

    expect(ActivityLog::where('action', ActivityAction::Deactivated)->sole()->changes)
        ->toBe(['status' => ['from' => 'active', 'to' => 'inactive']]);
    expect(ActivityLog::where('action', ActivityAction::InviteAccepted)->sole()->actor_id)->toBe($pending->id);
});

// --- Presenças ---

it('records who marked attendance and who was present', function () {
    $admin = actingAsAdmin();
    $family = Family::factory()->withMembers(2)->create();
    $members = $family->members->sortBy('name')->values();
    $date = today()->toDateString();

    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => [$members[0]->id]])->assertCreated();

    $log = ActivityLog::sole();
    expect($log->action)->toBe(ActivityAction::AttendanceRecorded)
        ->and($log->subject_type)->toBe('family')
        ->and($log->subject_name)->toBe($family->name)
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->changes)->toBe([
            'date' => ['from' => null, 'to' => $date],
            'present' => ['from' => null, 'to' => $members[0]->name],
        ]);
});

it('records a correction to an existing attendance with before and after', function () {
    actingAsAdmin();
    $family = Family::factory()->withMembers(1)->create();
    [$first, $second] = $family->members->sortBy('name')->values()->all();
    $date = today()->toDateString();

    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => [$first->id]]);
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => [$first->id, $second->id]]);
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => $date, 'present' => [$first->id, $second->id]]);

    $logs = ActivityLog::orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe([ActivityAction::AttendanceRecorded, ActivityAction::AttendanceUpdated])
        ->and($logs[1]->changes)->toBe([
            'date' => ['from' => $date, 'to' => $date],
            'present' => ['from' => $first->name, 'to' => "{$first->name}, {$second->name}"],
        ]);
});

// --- Famílias ---

it('records family creation, changes, reactivation and deletion', function () {
    actingAsAdmin();

    $this->postJson('/api/families', [
        'cep' => '63100-000', 'city' => 'Crato', 'street' => 'Rua A', 'number' => '1', 'neighborhood' => 'Centro',
        'responsible' => ['name' => 'Raimundo Bezerra', 'cpf' => MemberFactory::fakeCpf(), 'birth_date' => '1980-04-12', 'phone' => '(88) 9 9123-4567'],
        'members' => [],
    ])->assertCreated();
    $family = Family::latest('id')->first();
    $responsible = $family->responsible;

    $this->putJson("/api/families/{$family->id}", [
        'cep' => '63100-000', 'city' => 'Crato', 'street' => 'Rua B', 'number' => '1', 'neighborhood' => 'Centro',
        'responsible' => ['name' => $responsible->name, 'cpf' => $responsible->cpf, 'birth_date' => '1980-04-12', 'phone' => $responsible->phone],
        'members' => [['name' => 'João Bezerra', 'relationship' => 'Filho', 'birth_date' => '2014-07-20']],
    ])->assertOk();

    $family->update(['last_activity_on' => now()->subDays(200)]);
    $this->postJson("/api/families/{$family->id}/reactivate")->assertOk();
    $this->deleteJson("/api/families/{$family->id}")->assertNoContent();

    $logs = ActivityLog::orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe([
        ActivityAction::FamilyCreated,
        ActivityAction::FamilyUpdated,
        ActivityAction::FamilyReactivated,
        ActivityAction::FamilyDeleted,
    ])
        ->and($logs[1]->changes)->toBe([
            'street' => ['from' => 'Rua A', 'to' => 'Rua B'],
            'members' => ['from' => null, 'to' => 'João Bezerra'],
        ])
        ->and($logs[2]->changes)->toBe(['status' => ['from' => 'inactive', 'to' => 'active']])
        ->and($logs[3]->subject_name)->toBe($family->name);
});

// --- Listagem ---

it('lists the history newest first, with search, type and action filters', function () {
    $coordinator = actingAsCoordinator();
    $this->postJson('/api/admins', inviteAdminPayload())->assertCreated();
    $family = Family::factory()->withMembers(1)->create();
    $this->postJson("/api/families/{$family->id}/attendance", ['date' => today()->toDateString(), 'present' => []]);

    $this->getJson('/api/activity-logs')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.action', 'attendance_recorded')
        ->assertJsonPath('data.0.action_label', 'Presença registrada')
        ->assertJsonPath('data.0.subject.type', 'family')
        ->assertJsonPath('data.0.actor.name', $coordinator->name);

    $this->getJson('/api/activity-logs?search=larissa')->assertJsonCount(1, 'data');
    $this->getJson('/api/activity-logs?type=family')->assertJsonCount(1, 'data');
    $this->getJson('/api/activity-logs?action=invited')->assertJsonCount(1, 'data');
});

it('only lets the general coordination see the history', function () {
    actingAsAdmin();

    $this->getJson('/api/activity-logs')->assertForbidden();
});
