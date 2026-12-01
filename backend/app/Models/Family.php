<?php

namespace App\Models;

use App\Enums\City;
use App\Enums\FamilyStatus;
use Carbon\CarbonImmutable;
use Database\Factories\FamilyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $code
 * @property string $public_token
 * @property string $name
 * @property string $cep
 * @property City $city
 * @property string $street
 * @property string $number
 * @property string $neighborhood
 * @property string|null $reference
 * @property CarbonImmutable|null $last_attendance_on
 * @property CarbonImmutable $last_activity_on
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read FamilyStatus $status
 * @property-read Member|null $responsible
 */
#[Fillable(['name', 'cep', 'city', 'street', 'number', 'neighborhood', 'reference', 'last_attendance_on', 'last_activity_on'])]
class Family extends Model
{
    /** @use HasFactory<FamilyFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Family $family) {
            $family->code ??= self::generateCode();
            $family->public_token ??= Str::random(40);
            $family->last_activity_on ??= now();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'city' => City::class,
            'last_attendance_on' => 'date',
            'last_activity_on' => 'date',
        ];
    }

    /**
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class)->orderByDesc('is_responsible')->orderBy('birth_date');
    }

    /**
     * @return HasOne<Member, $this>
     */
    public function responsible(): HasOne
    {
        return $this->hasOne(Member::class)->where('is_responsible', true);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Encontro mais recente da família.
     *
     * @return HasOne<Attendance, $this>
     */
    public function latestAttendance(): HasOne
    {
        return $this->hasOne(Attendance::class)->latestOfMany('date');
    }

    public function getStatusAttribute(): FamilyStatus
    {
        return FamilyStatus::fromLastActivity($this->last_activity_on);
    }

    /**
     * Filtra famílias pela situação calculada.
     *
     * @param  Builder<Family>  $query
     */
    public function scopeWithStatus(Builder $query, FamilyStatus $status): void
    {
        $riskDate = now()->subDays(FamilyStatus::riskAfterDays())->toDateString();
        $inactiveDate = now()->subDays(FamilyStatus::inactiveAfterDays())->toDateString();

        match ($status) {
            FamilyStatus::Active => $query->where('last_activity_on', '>', $riskDate),
            FamilyStatus::Risk => $query->where('last_activity_on', '<=', $riskDate)->where('last_activity_on', '>', $inactiveDate),
            FamilyStatus::Inactive => $query->where('last_activity_on', '<=', $inactiveDate),
        };
    }

    /**
     * Busca por nome da família, código ou nome de algum membro.
     *
     * @param  Builder<Family>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('code', $term)
                ->orWhereHas('members', fn (Builder $m) => $m->where('name', 'like', "%{$term}%"));
        });
    }

    /**
     * Gera o nome da família a partir do último sobrenome do responsável.
     */
    public static function nameFromResponsible(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $surname = count($parts) > 1 ? end($parts) : ($parts[0] ?? '');

        return 'Família '.Str::ucfirst($surname);
    }

    private static function generateCode(): string
    {
        do {
            $code = (string) random_int(10000, 99999);
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
