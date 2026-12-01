<?php

namespace App\Reports;

enum ReportType: string
{
    case EvasionAlert = 'evasion_alert';
    case AttendanceRate = 'attendance_rate';
    case ByStatus = 'by_status';
    case Registry = 'registry';
    case ActiveVsInactive = 'active_vs_inactive';

    public function title(): string
    {
        return match ($this) {
            self::EvasionAlert => 'Alerta precoce de evasão',
            self::AttendanceRate => 'Assiduidade e taxa de retenção',
            self::ByStatus => 'Famílias por status',
            self::Registry => 'Cadastro geral de famílias',
            self::ActiveVsInactive => 'Comparativo ativos vs. inativos',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::EvasionAlert => 'Famílias sem presença há mais de 60 dias.',
            self::AttendanceRate => 'Percentual de presença por família no período.',
            self::ByStatus => 'Quantidade de famílias ativas, em risco e inativas.',
            self::Registry => 'Lista completa com membros, contatos e endereço.',
            self::ActiveVsInactive => 'Evolução mês a mês da situação das famílias.',
        };
    }
}
