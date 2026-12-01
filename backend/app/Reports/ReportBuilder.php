<?php

namespace App\Reports;

use App\Enums\FamilyStatus;
use App\Models\Family;
use App\Models\Member;
use App\Support\AttendanceStats;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Monta os dados de cada tipo de relatório.
 */
class ReportBuilder
{
    public function build(ReportType $type, CarbonImmutable $from, CarbonImmutable $to): Report
    {
        $period = $from->format('d/m/Y').' a '.$to->format('d/m/Y');

        [$columns, $rows, $summary] = match ($type) {
            ReportType::EvasionAlert => $this->evasionAlert(),
            ReportType::AttendanceRate => $this->attendanceRate($from, $to),
            ReportType::ByStatus => $this->byStatus(),
            ReportType::Registry => $this->registry(),
            ReportType::ActiveVsInactive => $this->activeVsInactive($from, $to),
        };

        return new Report($type->title(), $type->description(), $period, $columns, $rows, $summary);
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|null>>, 2: array<string, string|int>}
     */
    private function evasionAlert(): array
    {
        $families = Family::query()
            ->where('last_activity_on', '<=', now()->subDays(FamilyStatus::riskAfterDays())->toDateString())
            ->with('responsible')
            ->orderBy('last_activity_on')
            ->get();

        $rows = array_values($families->map(fn (Family $f) => [
            $f->code,
            $f->name,
            $f->responsible?->name,
            $this->phone($f->responsible?->phone),
            $f->city->value,
            $f->last_attendance_on?->format('d/m/Y') ?? 'Nunca',
            (int) $f->last_activity_on->diffInDays(now()),
            $f->status->label(),
        ])->all());

        return [
            ['Código', 'Família', 'Responsável', 'Telefone', 'Cidade', 'Última presença', 'Dias sem atividade', 'Status'],
            $rows,
            ['Famílias em alerta' => count($rows)],
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|null>>, 2: array<string, string|int>}
     */
    private function attendanceRate(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $stats = DB::table('attendance_member')
            ->join('attendances', 'attendances.id', '=', 'attendance_member.attendance_id')
            ->whereDate('attendances.date', '>=', $from->toDateString())
            ->whereDate('attendances.date', '<=', $to->toDateString())
            ->groupBy('attendances.family_id')
            ->selectRaw('attendances.family_id as family_id')
            ->selectRaw('COUNT(DISTINCT attendances.id) as meetings')
            ->selectRaw('SUM(CASE WHEN attendance_member.present THEN 1 ELSE 0 END) as presences')
            ->selectRaw('SUM(CASE WHEN attendance_member.present THEN 0 ELSE 1 END) as absences')
            ->get()
            ->keyBy('family_id');

        $totalPresences = 0;
        $totalAbsences = 0;
        $rows = [];

        foreach (Family::query()->orderBy('name')->get() as $family) {
            $row = $stats->get($family->id);
            $presences = (int) ($row->presences ?? 0);
            $absences = (int) ($row->absences ?? 0);
            $totalPresences += $presences;
            $totalAbsences += $absences;
            $rate = AttendanceStats::rate($presences, $absences);

            $rows[] = [$family->code, $family->name, (int) ($row->meetings ?? 0), $presences, $absences, $rate === null ? '—' : $rate.'%'];
        }

        $overall = AttendanceStats::rate($totalPresences, $totalAbsences);

        return [
            ['Código', 'Família', 'Encontros', 'Presenças', 'Faltas', 'Taxa de presença'],
            $rows,
            [
                'Presenças no período' => $totalPresences,
                'Faltas no período' => $totalAbsences,
                'Taxa geral' => $overall === null ? '—' : $overall.'%',
            ],
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|null>>, 2: array<string, string|int>}
     */
    private function byStatus(): array
    {
        $families = Family::query()->with('responsible')->withCount('members')->orderBy('name')->get();
        $grouped = $families->groupBy(fn (Family $f) => $f->status->value);

        $rows = array_values($families
            ->sortBy(fn (Family $f) => array_search($f->status, FamilyStatus::cases(), true))
            ->map(fn (Family $f) => [
                $f->status->label(),
                $f->code,
                $f->name,
                $f->responsible?->name,
                (int) $f->getAttribute('members_count'),
                $f->city->value,
                $f->last_attendance_on?->format('d/m/Y') ?? 'Nunca',
            ])->all());

        return [
            ['Status', 'Código', 'Família', 'Responsável', 'Membros', 'Cidade', 'Última presença'],
            $rows,
            [
                'Ativas' => $grouped->get(FamilyStatus::Active->value, collect())->count(),
                'Em risco' => $grouped->get(FamilyStatus::Risk->value, collect())->count(),
                'Inativas' => $grouped->get(FamilyStatus::Inactive->value, collect())->count(),
                'Total' => $families->count(),
            ],
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|null>>, 2: array<string, string|int>}
     */
    private function registry(): array
    {
        $families = Family::query()->with('members')->orderBy('name')->get();
        $rows = [];

        foreach ($families as $family) {
            foreach ($family->members as $member) {
                /** @var Member $member */
                $rows[] = [
                    $family->code,
                    $family->name,
                    $member->name,
                    $member->relationship,
                    $member->birth_date->format('d/m/Y'),
                    $this->phone($member->phone),
                    "{$family->street}, {$family->number} — {$family->neighborhood}",
                    $family->city->value,
                ];
            }
        }

        return [
            ['Código', 'Família', 'Membro', 'Parentesco', 'Nascimento', 'Telefone', 'Endereço', 'Cidade'],
            $rows,
            ['Famílias' => $families->count(), 'Pessoas' => count($rows)],
        ];
    }

    /**
     * Situação das famílias no fim de cada mês do período.
     *
     * @return array{0: list<string>, 1: list<list<string|int|null>>, 2: array<string, string|int>}
     */
    private function activeVsInactive(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $presenceDates = DB::table('attendances')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('attendance_member')
                ->whereColumn('attendance_member.attendance_id', 'attendances.id')
                ->where('attendance_member.present', true))
            ->select(['family_id', 'date'])
            ->orderBy('date')
            ->get()
            ->groupBy('family_id')
            ->map(fn (Collection $rows) => $rows->map(fn ($row) => substr((string) $row->date, 0, 10)));

        $families = Family::query()->get(['id', 'created_at']);
        $rows = [];

        for ($month = $from->startOfMonth(); $month->lessThanOrEqualTo($to); $month = $month->addMonth()) {
            $end = $month->endOfMonth()->min(now());
            $counts = [FamilyStatus::Active->value => 0, FamilyStatus::Risk->value => 0, FamilyStatus::Inactive->value => 0];

            foreach ($families as $family) {
                if (! $family->created_at || $family->created_at->greaterThan($end)) {
                    continue;
                }

                $lastPresence = $presenceDates->get($family->id, collect())
                    ->filter(fn (string $d) => $d <= $end->toDateString())
                    ->last();
                $reference = $lastPresence ? CarbonImmutable::parse($lastPresence)->max($family->created_at) : $family->created_at;

                $days = (int) $reference->startOfDay()->diffInDays($end->startOfDay());
                $status = match (true) {
                    $days >= FamilyStatus::inactiveAfterDays() => FamilyStatus::Inactive,
                    $days >= FamilyStatus::riskAfterDays() => FamilyStatus::Risk,
                    default => FamilyStatus::Active,
                };
                $counts[$status->value]++;
            }

            $total = array_sum($counts);
            $rows[] = [
                ucfirst($month->translatedFormat('F/Y')),
                $counts['active'],
                $counts['risk'],
                $counts['inactive'],
                $total,
                $total > 0 ? round($counts['active'] / $total * 100).'%' : '—',
            ];
        }

        return [
            ['Mês', 'Ativas', 'Em risco', 'Inativas', 'Total', '% ativas'],
            $rows,
            [],
        ];
    }

    private function phone(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        return strlen($phone) === 11
            ? sprintf('(%s) %s-%s', substr($phone, 0, 2), substr($phone, 2, 5), substr($phone, 7))
            : sprintf('(%s) %s-%s', substr($phone, 0, 2), substr($phone, 2, 4), substr($phone, 6));
    }
}
