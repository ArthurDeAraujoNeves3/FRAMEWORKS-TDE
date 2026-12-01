<?php

namespace App\Http\Controllers\Api;

use App\Actions\RecordAttendance;
use App\Http\Controllers\Controller;
use App\Models\Family;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    /**
     * Presença registrada para a família em uma data (para preencher o modal).
     */
    public function show(Request $request, Family $family): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date']]);

        $attendance = $family->attendances()
            ->whereDate('date', $data['date'])
            ->first();

        return response()->json([
            'data' => $attendance ? [
                'date' => $attendance->date->toDateString(),
                'note' => $attendance->note,
                'present' => $attendance->presentMemberIds(),
            ] : null,
        ]);
    }

    public function store(Request $request, Family $family, RecordAttendance $recordAttendance): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'present' => ['present', 'array'],
            'present.*' => ['integer', Rule::exists('members', 'id')->where('family_id', $family->id)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance = $recordAttendance->handle(
            $family,
            CarbonImmutable::parse($data['date']),
            array_values(array_map('intval', $data['present'])),
            $data['note'] ?? null,
            $request->user(),
        );

        $presentCount = count($attendance->presentMemberIds());

        return response()->json([
            'data' => [
                'id' => $attendance->id,
                'date' => $attendance->date->toDateString(),
                'present_count' => $presentCount,
                'members_count' => $attendance->members->count(),
            ],
        ], 201);
    }
}
