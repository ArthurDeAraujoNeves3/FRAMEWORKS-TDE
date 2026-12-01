<?php

use App\Models\User;

it('logs in with valid credentials and returns a token', function () {
    $user = User::factory()->create(['email' => 'ana@bloom.org.br']);

    $this->postJson('/api/login', ['email' => 'ana@bloom.org.br', 'password' => 'password'])
        ->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'position', 'is_coordinator']])
        ->assertJsonPath('user.id', $user->id);

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('rejects invalid credentials', function () {
    User::factory()->create(['email' => 'ana@bloom.org.br']);

    $this->postJson('/api/login', ['email' => 'ana@bloom.org.br', 'password' => 'errada'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('blocks inactive and pending admins', function (string $state) {
    User::factory()->{$state}()->create(['email' => 'ana@bloom.org.br', 'password' => 'password']);

    $this->postJson('/api/login', ['email' => 'ana@bloom.org.br', 'password' => 'password'])
        ->assertUnprocessable();
})->with(['inactive', 'pending']);

it('returns the authenticated user', function () {
    $user = actingAsAdmin();

    $this->getJson('/api/me')->assertOk()->assertJsonPath('data.email', $user->email);
});

it('requires authentication', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('logs out revoking the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('painel')->plainTextToken;

    $this->withToken($token)->postJson('/api/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});
