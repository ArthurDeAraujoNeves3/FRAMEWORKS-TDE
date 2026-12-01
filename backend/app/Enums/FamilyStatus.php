<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Situação da família, calculada pelos dias sem atividade
 * (última presença, reativação ou cadastro).
 */
enum FamilyStatus: string
{
    case Active = 'active';
    case Risk = 'risk';
    case Inactive = 'inactive';

    public static function fromLastActivity(CarbonInterface $lastActivity): self
    {
        $days = (int) $lastActivity->copy()->startOfDay()->diffInDays(now()->startOfDay());

        return match (true) {
            $days >= self::inactiveAfterDays() => self::Inactive,
            $days >= self::riskAfterDays() => self::Risk,
            default => self::Active,
        };
    }

    public static function riskAfterDays(): int
    {
        return (int) config('bloom.risk_after_days', 60);
    }

    public static function inactiveAfterDays(): int
    {
        return (int) config('bloom.inactive_after_days', 180);
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Risk => 'Risco de evasão',
            self::Inactive => 'Inativo',
        };
    }
}
