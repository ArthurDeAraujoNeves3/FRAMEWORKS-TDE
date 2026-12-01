<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma alteração feita no sistema: o que mudou, em qual registro e quem fez.
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string|null $actor_name
 * @property string $subject_type
 * @property int|null $subject_id
 * @property string $subject_name
 * @property string|null $subject_detail
 * @property ActivityAction $action
 * @property array<string, array{from: mixed, to: mixed}>|null $changes
 * @property CarbonImmutable $created_at
 */
#[Fillable(['actor_id', 'actor_name', 'subject_type', 'subject_id', 'subject_name', 'subject_detail', 'action', 'changes'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'changes' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * Registra uma alteração na conta de administrador `$account`, feita por `$actor`.
     *
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public static function forAccount(User $account, ActivityAction $action, ?User $actor, ?array $changes = null): self
    {
        return self::write($action, $actor, $account->id, $account->name, $account->email, $changes);
    }

    /**
     * Registra uma alteração na família `$family` (inclui presenças), feita por `$actor`.
     *
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public static function forFamily(Family $family, ActivityAction $action, ?User $actor, ?array $changes = null): self
    {
        return self::write($action, $actor, $family->id, $family->name, "ID {$family->code}", $changes);
    }

    /**
     * Diferença entre dois retratos do mesmo registro, só com o que mudou.
     *
     * @param  array<string, string|null>  $before
     * @param  array<string, string|null>  $after
     * @return array<string, array{from: string|null, to: string|null}>
     */
    public static function diff(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $field => $value) {
            if (($before[$field] ?? null) !== $value) {
                $changes[$field] = ['from' => $before[$field] ?? null, 'to' => $value];
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    private static function write(ActivityAction $action, ?User $actor, int $subjectId, string $name, ?string $detail, ?array $changes): self
    {
        return self::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'subject_type' => $action->subjectType(),
            'subject_id' => $subjectId,
            'subject_name' => $name,
            'subject_detail' => $detail,
            'action' => $action,
            'changes' => $changes ?: null,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Busca pelo nome/detalhe do registro alterado ou pelo nome de quem fez.
     *
     * @param  Builder<ActivityLog>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $q->where('subject_name', 'like', "%{$term}%")
                ->orWhere('subject_detail', 'like', "%{$term}%")
                ->orWhere('actor_name', 'like', "%{$term}%");
        });
    }
}
