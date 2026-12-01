<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $family_id
 * @property string $name
 * @property string $relationship
 * @property CarbonImmutable $birth_date
 * @property string|null $cpf
 * @property string|null $phone
 * @property string|null $education
 * @property bool $is_responsible
 * @property bool $participates
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Family $family
 */
#[Fillable(['name', 'relationship', 'birth_date', 'cpf', 'phone', 'education', 'is_responsible', 'participates'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_responsible' => 'boolean',
            'participates' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function age(): int
    {
        return (int) $this->birth_date->diffInYears(now());
    }
}
