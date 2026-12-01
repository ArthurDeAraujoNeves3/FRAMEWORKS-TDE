<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas agregadas de presenças por membro.
 */
class AttendanceStats
{
    /**
     * Presenças e faltas por membro de uma família num período.
     *
     * @return Collection<int, array{presences: int, absences: int}> indexado pelo id do membro
     */
    public static function byMember(int $familyId, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        return DB::table('attendance_member')
            ->join('attendances', 'attendances.id', '=', 'attendance_member.attendance_id')
            ->where('attendances.family_id', $familyId)
            ->when($from, fn ($q) => $q->whereDate('attendances.date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('attendances.date', '<=', $to->toDateString()))
            ->groupBy('attendance_member.member_id')
            ->selectRaw('attendance_member.member_id as member_id')
            ->selectRaw('SUM(CASE WHEN attendance_member.present THEN 1 ELSE 0 END) as presences')
            ->selectRaw('SUM(CASE WHEN attendance_member.present THEN 0 ELSE 1 END) as absences')
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->member_id => [
                'presences' => (int) $row->presences,
                'absences' => (int) $row->absences,
            ]]);
    }

    /**
     * Total de presenças (de membros) registradas num período, em todas as famílias.
     */
    public static function presencesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return DB::table('attendance_member')
            ->join('attendances', 'attendances.id', '=', 'attendance_member.attendance_id')
            ->whereDate('attendances.date', '>=', $from->toDateString())
            ->whereDate('attendances.date', '<=', $to->toDateString())
            ->where('attendance_member.present', true)
            ->count();
    }

    public static function rate(int $presences, int $absences): ?int
    {
        $total = $presences + $absences;

        return $total > 0 ? (int) round($presences / $total * 100) : null;
    }
}
