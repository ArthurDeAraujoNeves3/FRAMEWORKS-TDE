<?php

namespace App\Http\Controllers\Api;

use App\Enums\FamilyStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Family;
use App\Support\AttendanceStats;
use Illuminate\Http\JsonResponse;

/**
 * Cards de resumo da tela de Frequência.
 */
class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        return response()->json([
            'data' => [
                'active_families' => Family::withStatus(FamilyStatus::Active)->count(),
                'new_families_this_month' => Family::where('created_at', '>=', $monthStart)->count(),
                'presences_this_month' => AttendanceStats::presencesBetween($monthStart, $monthEnd),
                'last_update' => Attendance::latest('updated_at')->first()?->updated_at?->toIso8601String(),
                'risk_families' => Family::withStatus(FamilyStatus::Risk)->count(),
                'inactive_families' => Family::withStatus(FamilyStatus::Inactive)->count(),
                'risk_after_days' => FamilyStatus::riskAfterDays(),
                'inactive_after_days' => FamilyStatus::inactiveAfterDays(),
            ],
        ]);
    }
}
