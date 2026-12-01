<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Member;
use App\Support\AttendanceStats;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Página pública da família (acesso pelo link/QR code, sem login).
 */
class PublicFamilyController extends Controller
{
    public function __invoke(Request $request, string $token): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $family = Family::where('public_token', $token)->firstOrFail();

        $month = isset($data['month'])
            ? CarbonImmutable::createFromFormat('Y-m', $data['month'])->startOfMonth()
            : now()->startOfMonth();
        $monthEnd = $month->endOfMonth();

        $monthly = AttendanceStats::byMember($family->id, $month, $monthEnd);
        $allTime = AttendanceStats::byMember($family->id);

        $members = $family->members()->get()
            ->filter(fn (Member $member) => $member->participates || $monthly->has($member->id))
            ->map(function (Member $member) use ($monthly, $allTime) {
                $stats = $monthly->get($member->id, ['presences' => 0, 'absences' => 0]);
                $presences = $stats['presences'];
                $absences = $stats['absences'];

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'relationship' => $member->relationship,
                    'presences' => $presences,
                    'absences' => $absences,
                    'meetings' => $presences + $absences,
                    'rate' => AttendanceStats::rate($presences, $absences),
                    'total_presences' => $allTime->get($member->id, ['presences' => 0, 'absences' => 0])['presences'],
                ];
            })
            ->values();

        $presences = (int) $members->sum('presences');
        $absences = (int) $members->sum('absences');

        $firstMonth = CarbonImmutable::parse($family->attendances()->min('date') ?? $family->created_at)->startOfMonth();

        return response()->json([
            'data' => [
                'family' => [
                    'name' => $family->name,
                    'code' => $family->code,
                    'city' => $family->city->value,
                ],
                'month' => $month->format('Y-m'),
                'first_month' => $firstMonth->format('Y-m'),
                'current_month' => now()->format('Y-m'),
                'summary' => [
                    'rate' => AttendanceStats::rate($presences, $absences),
                    'presences' => $presences,
                    'absences' => $absences,
                    'meetings' => $presences + $absences,
                    'total_presences' => (int) $members->sum('total_presences'),
                    'members_count' => $members->count(),
                ],
                'members' => $members,
            ],
        ]);
    }
}
