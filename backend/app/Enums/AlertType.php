<?php

namespace App\Enums;

/**
 * Tipos de notificação gerados pelo sistema.
 */
enum AlertType: string
{
    case AbsenceStreak = 'absence_streak';
    case FamilyRisk = 'family_risk';
    case FamilyInactive = 'family_inactive';
    case InvitePending = 'invite_pending';
    case InviteAccepted = 'invite_accepted';

    public function label(): string
    {
        return match ($this) {
            self::AbsenceStreak => 'Faltas seguidas',
            self::FamilyRisk => 'Risco de evasão',
            self::FamilyInactive => 'Família inativa',
            self::InvitePending => 'Convite pendente',
            self::InviteAccepted => 'Convite aceito',
        };
    }

    /** "danger", "warning" ou "info": define a cor do alerta na tela. */
    public function severity(): string
    {
        return match ($this) {
            self::FamilyInactive => 'danger',
            self::AbsenceStreak, self::FamilyRisk, self::InvitePending => 'warning',
            self::InviteAccepted => 'info',
        };
    }

    /** Quem recebe: "all" (todos os administradores) ou "coordinators". */
    public function audience(): string
    {
        return match ($this) {
            self::InvitePending, self::InviteAccepted => 'coordinators',
            default => 'all',
        };
    }
}
