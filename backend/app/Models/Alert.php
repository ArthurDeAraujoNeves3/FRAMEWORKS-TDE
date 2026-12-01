<?php

namespace App\Models;

use App\Enums\AlertType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Notificação do sistema (ex.: membro com muitas faltas, família em risco de evasão).
 *
 * @property int $id
 * @property AlertType $type
 * @property string $key
 * @property string $audience
 * @property int|null $family_id
 * @property int|null $member_id
 * @property int|null $user_id
 * @property string $title
 * @property string $message
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['type', 'key', 'audience', 'family_id', 'member_id', 'user_id', 'title', 'message', 'resolved_at'])]
class Alert extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'resolved_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * Cria o alerta se ainda não existir um para a mesma situação (`key`).
     * Se já existir, só atualiza o texto e o reabre, sem marcar como novo.
     *
     * @param  array{family_id?: int|null, member_id?: int|null, user_id?: int|null}  $links
     */
    public static function raise(AlertType $type, string $key, string $title, string $message, array $links = []): self
    {
        $alert = self::firstOrNew(['key' => $key]);
        $alert->fill([
            ...$links,
            'type' => $type,
            'audience' => $type->audience(),
            'title' => $title,
            'message' => $message,
            'resolved_at' => null,
        ])->save();

        return $alert;
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Usuários que já leram esta notificação.
     *
     * @return BelongsToMany<User, $this>
     */
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'alert_reads')->withPivot('read_at');
    }

    /**
     * Notificações que o usuário pode ver (as da coordenação só para ela).
     *
     * @param  Builder<Alert>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isCoordinator()) {
            $query->where('audience', 'all');
        }
    }

    /**
     * Notificações abertas (não resolvidas) que o usuário ainda não leu.
     *
     * @param  Builder<Alert>  $query
     */
    public function scopeUnreadBy(Builder $query, User $user): void
    {
        $query->whereNull('resolved_at')
            ->whereDoesntHave('readers', fn (Builder $q) => $q->whereKey($user->id));
    }
}
