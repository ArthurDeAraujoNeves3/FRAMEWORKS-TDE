<?php

namespace App\Models;

use App\Enums\City;
use App\Enums\Position;
use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Administrador do painel.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property Position $position
 * @property City $unit
 * @property UserStatus $status
 * @property string|null $invite_token
 * @property CarbonImmutable|null $invited_at
 * @property CarbonImmutable|null $last_login_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'position', 'unit', 'status', 'invite_token', 'invited_at', 'last_login_at'])]
#[Hidden(['password', 'remember_token', 'invite_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'position' => Position::class,
            'unit' => City::class,
            'status' => UserStatus::class,
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isCoordinator(): bool
    {
        return $this->position === Position::GeneralCoordination;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }
}
