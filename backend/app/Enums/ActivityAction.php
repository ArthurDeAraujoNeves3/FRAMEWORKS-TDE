<?php

namespace App\Enums;

/**
 * O que foi alterado no sistema (para o histórico de alterações).
 */
enum ActivityAction: string
{
    // Contas de administrador
    case Invited = 'invited';
    case Updated = 'updated';
    case InviteResent = 'invite_resent';
    case InviteAccepted = 'invite_accepted';
    case Deactivated = 'deactivated';
    case Activated = 'activated';

    // Famílias
    case FamilyCreated = 'family_created';
    case FamilyUpdated = 'family_updated';
    case FamilyDeleted = 'family_deleted';
    case FamilyReactivated = 'family_reactivated';

    // Presenças
    case AttendanceRecorded = 'attendance_recorded';
    case AttendanceUpdated = 'attendance_updated';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Convite enviado',
            self::Updated => 'Conta alterada',
            self::InviteResent => 'Convite reenviado',
            self::InviteAccepted => 'Convite aceito',
            self::Deactivated => 'Acesso desativado',
            self::Activated => 'Acesso reativado',
            self::FamilyCreated => 'Família cadastrada',
            self::FamilyUpdated => 'Família alterada',
            self::FamilyDeleted => 'Família excluída',
            self::FamilyReactivated => 'Família reativada',
            self::AttendanceRecorded => 'Presença registrada',
            self::AttendanceUpdated => 'Presença alterada',
        };
    }

    /**
     * Tipo de registro afetado: "account" (conta) ou "family" (família).
     */
    public function subjectType(): string
    {
        return match ($this) {
            self::Invited, self::Updated, self::InviteResent, self::InviteAccepted, self::Deactivated, self::Activated => 'account',
            default => 'family',
        };
    }
}
