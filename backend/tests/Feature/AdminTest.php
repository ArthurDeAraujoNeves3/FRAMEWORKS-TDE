<?php

use App\Enums\UserStatus;
use App\Mail\AdminInvite;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(fn () => Mail::fake());

it('lists admins with status counts', function () {
    actingAsCoordinator();
    User::factory()->count(2)->create();
    User::factory()->pending()->create();
    User::factory()->inactive()->create();

    $this->getJson('/api/admins')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('counts', ['all' => 5, 'active' => 3, 'pending' => 1, 'inactive' => 1]);
});

it('lets the coordinator invite a new admin', function () {
    actingAsCoordinator();

    $this->postJson('/api/admins', [
        'name' => 'Larissa Bezerra',
        'email' => 'larissa@bloom.org.br',
        'position' => 'Educador social',
        'unit' => 'Quitaiús',
    ])->assertCreated()->assertJsonPath('data.status', 'pending');

    $invited = User::where('email', 'larissa@bloom.org.br')->first();
    expect($invited->invite_token)->not->toBeNull()->and($invited->password)->toBeNull();
    Mail::assertSent(AdminInvite::class, fn (AdminInvite $mail) => $mail->hasTo('larissa@bloom.org.br'));
});

it('forbids non coordinators from managing admins', function () {
    actingAsAdmin();
    $other = User::factory()->create();

    $this->postJson('/api/admins', ['name' => 'X', 'email' => 'x@x.com', 'position' => 'Educador social', 'unit' => 'Crato'])->assertForbidden();
    $this->postJson("/api/admins/{$other->id}/deactivate")->assertForbidden();
});

it('accepts an invite setting the password', function () {
    $invited = User::factory()->pending()->create();

    $this->getJson("/api/invites/{$invited->invite_token}")->assertOk()->assertJsonPath('data.email', $invited->email);

    $this->postJson("/api/invites/{$invited->invite_token}", ['password' => 'senhaSegura1', 'password_confirmation' => 'senhaSegura1'])
        ->assertOk()
        ->assertJsonStructure(['token', 'user']);

    $invited->refresh();
    expect($invited->status)->toBe(UserStatus::Active)->and($invited->invite_token)->toBeNull();

    $this->postJson('/api/login', ['email' => $invited->email, 'password' => 'senhaSegura1'])->assertOk();
});

it('resends an invite with a new token', function () {
    actingAsCoordinator();
    $invited = User::factory()->pending()->create();
    $oldToken = $invited->invite_token;

    $this->postJson("/api/admins/{$invited->id}/resend-invite")->assertOk();

    expect($invited->fresh()->invite_token)->not->toBe($oldToken);
    Mail::assertSent(AdminInvite::class);
});

it('deactivates and reactivates an admin revoking tokens', function () {
    actingAsCoordinator();
    $admin = User::factory()->create();
    $admin->createToken('painel');

    $this->postJson("/api/admins/{$admin->id}/deactivate")->assertOk()->assertJsonPath('data.status', 'inactive');
    expect($admin->tokens()->count())->toBe(0);

    $this->postJson("/api/admins/{$admin->id}/activate")->assertOk()->assertJsonPath('data.status', 'active');
});

it('prevents the coordinator from deactivating themselves', function () {
    $me = actingAsCoordinator();

    $this->postJson("/api/admins/{$me->id}/deactivate")->assertUnprocessable();
});

it('does not create the admin when the invite e-mail fails', function () {
    actingAsCoordinator();
    Mail::shouldReceive('to->send')->andThrow(new TransportException('Connection refused'));

    $this->postJson('/api/admins', [
        'name' => 'Larissa Bezerra',
        'email' => 'larissa@bloom.org.br',
        'position' => 'Educador social',
        'unit' => 'Quitaiús',
    ])->assertStatus(503)->assertJsonPath('message', fn (string $message) => str_contains($message, 'e-mail de convite'));

    expect(User::where('email', 'larissa@bloom.org.br')->exists())->toBeFalse();
});
