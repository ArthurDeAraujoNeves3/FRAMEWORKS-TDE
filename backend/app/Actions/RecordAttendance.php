<?php

namespace App\Actions;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Family;
use App\Models\User;
use App\Services\AlertScanner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Registra (ou corrige) a presença dos membros de uma família em uma data.
 */
class RecordAttendance
{
    public function __construct(private AlertScanner $alerts) {}

    /**
     * @param  list<int>  $presentMemberIds
     */
    public function handle(Family $family, CarbonImmutable $date, array $presentMemberIds, ?string $note, ?User $user): Attendance
    {
        return DB::transaction(function () use ($family, $date, $presentMemberIds, $note, $user) {
            $existing = $family->attendances()->whereDate('date', $date->toDateString())->first();
            $before = $existing ? $this->snapshot($existing) : null;
            $attendance = $existing ?? $family->attendances()->make(['date' => $date->toDateString()]);

            $attendance->fill(['note' => $note, 'user_id' => $user?->id])->save();

            $participants = $family->members()->where('participates', true)->pluck('id');

            $attendance->members()->sync(
                $participants->mapWithKeys(fn (int $id) => [
                    $id => ['present' => in_array($id, $presentMemberIds, true)],
                ])->all(),
            );

            $this->refreshFamilyDates($family);
            $this->log($family, $attendance, $before, $user);

            // Atualiza as notificações de faltas seguidas e de risco de evasão
            $this->alerts->checkAbsences($family);
            $this->alerts->refreshFamily($family);

            return $attendance->load('members');
        });
    }

    /**
     * Registra no histórico quem marcou (ou corrigiu) a presença e o que mudou.
     *
     * @param  array<string, string|null>|null  $before
     */
    private function log(Family $family, Attendance $attendance, ?array $before, ?User $user): void
    {
        $after = $this->snapshot($attendance);

        if ($before === null) {
            ActivityLog::forFamily($family, ActivityAction::AttendanceRecorded, $user, [
                'date' => ['from' => null, 'to' => $after['date']],
                'present' => ['from' => null, 'to' => $after['present']],
                ...($after['note'] !== null ? ['note' => ['from' => null, 'to' => $after['note']]] : []),
            ]);

            return;
        }

        $changes = ActivityLog::diff($before, $after);

        if ($changes !== []) {
            // A data identifica o encontro corrigido, mesmo sem ter mudado
            ActivityLog::forFamily($family, ActivityAction::AttendanceUpdated, $user, [
                'date' => ['from' => $after['date'], 'to' => $after['date']],
                ...$changes,
            ]);
        }
    }

    /**
     * Retrato de um encontro: data, quem esteve presente e observação.
     *
     * @return array{date: string, present: string, note: string|null}
     */
    private function snapshot(Attendance $attendance): array
    {
        $present = $attendance->members()->wherePivot('present', true)->orderBy('name')->pluck('name');

        return [
            'date' => $attendance->date->toDateString(),
            'present' => $present->isEmpty() ? 'Ninguém' : $present->implode(', '),
            'note' => $attendance->note,
        ];
    }

    /**
     * Atualiza a data da última presença e da última atividade da família.
     */
    private function refreshFamilyDates(Family $family): void
    {
        $lastAttendance = $family->attendances()
            ->whereHas('members', fn ($q) => $q->where('present', true))
            ->max('date');

        $family->last_attendance_on = $lastAttendance ? CarbonImmutable::parse($lastAttendance) : null;

        if ($family->last_attendance_on && $family->last_attendance_on->greaterThan($family->last_activity_on)) {
            $family->last_activity_on = $family->last_attendance_on;
        }

        $family->save();
    }
}
