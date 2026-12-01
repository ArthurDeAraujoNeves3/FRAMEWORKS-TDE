<?php

namespace App\Http\Controllers\Api;

use App\Enums\City;
use App\Enums\FamilyStatus;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use App\Services\AlertScanner;
use App\Support\AttendanceStats;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Indicadores e séries da tela inicial (Início), filtráveis por período, cidade e situação:
 * KPIs (com comparação ao período anterior), presenças por mês,
 * situação das famílias, cidades, faixas etárias, dias da semana e famílias que pedem atenção.
 */
class InsightsController extends Controller
{
    private const AGE_BANDS = [
        ['label' => '0 a 5 anos', 'min' => 0, 'max' => 5],
        ['label' => '6 a 11 anos', 'min' => 6, 'max' => 11],
        ['label' => '12 a 17 anos', 'min' => 12, 'max' => 17],
        ['label' => '18 a 29 anos', 'min' => 18, 'max' => 29],
        ['label' => '30 a 59 anos', 'min' => 30, 'max' => 59],
        ['label' => '60 anos ou mais', 'min' => 60, 'max' => 200],
    ];

    private const WEEKDAYS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

    /** Período máximo que pode ser filtrado, em meses. */
    private const MAX_MONTHS = 36;

    public function __invoke(Request $request, AlertScanner $scanner): JsonResponse
    {
        $scanner->scanIfDue();

        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m'],
            'to' => ['nullable', 'date_format:Y-m'],
            'city' => ['nullable', Rule::enum(City::class)],
            'status' => ['nullable', Rule::enum(FamilyStatus::class)],
        ]);

        $today = CarbonImmutable::today();
        $to = isset($filters['to']) ? CarbonImmutable::createFromFormat('!Y-m', $filters['to'])->endOfMonth() : $today->endOfMonth();
        $to = $to->greaterThan($today->endOfMonth()) ? $today->endOfMonth() : $to;
        $from = isset($filters['from']) ? CarbonImmutable::createFromFormat('!Y-m', $filters['from']) : $to->startOfMonth()->subMonths(11);

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'O mês inicial precisa ser anterior ao mês final.']);
        }

        $months = (int) $from->diffInMonths($to->startOfMonth()) + 1;
        if ($months > self::MAX_MONTHS) {
            throw ValidationException::withMessages(['from' => 'Escolha um período de até '.self::MAX_MONTHS.' meses.']);
        }

        // Período anterior de mesmo tamanho, para comparar os indicadores
        $previousFrom = $from->subMonths($months);
        $previousTo = $from->subDay();

        // Famílias no recorte (cidade e situação)
        $families = Family::query()
            ->withCount('members')
            ->when($filters['city'] ?? null, fn ($q, $city) => $q->where('city', $city))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->withStatus(FamilyStatus::from($status)))
            ->get();
        $familyIds = array_values($families->map(fn (Family $f) => $f->id)->all());

        // Uma linha por membro marcado em cada encontro (período atual e anterior)
        $marks = DB::table('attendance_member')
            ->join('attendances', 'attendances.id', '=', 'attendance_member.attendance_id')
            ->join('members', 'members.id', '=', 'attendance_member.member_id')
            ->whereIn('attendances.family_id', $familyIds)
            ->whereDate('attendances.date', '>=', $previousFrom->toDateString())
            ->whereDate('attendances.date', '<=', $to->toDateString())
            ->get(['attendances.id as attendance_id', 'attendances.date', 'attendance_member.present', 'members.birth_date'])
            ->map(fn ($row) => [
                'attendance_id' => (int) $row->attendance_id,
                'date' => CarbonImmutable::parse($row->date),
                'present' => (bool) $row->present,
                'age' => CarbonImmutable::parse($row->birth_date)->age,
            ]);

        $inRange = fn (CarbonImmutable $start, CarbonImmutable $end) => $marks
            ->filter(fn (array $m) => $m['date']->betweenIncluded($start->startOfDay(), $end->endOfDay()))
            ->values();
        $current = $inRange($from, $to);
        $previous = $inRange($previousFrom, $previousTo);

        /** @var User $user */
        $user = $request->user();
        $filtered = isset($filters['city']) || isset($filters['status']);

        return response()->json([
            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => ($to->greaterThan($today) ? $today : $to)->toDateString(),
                    'months' => $months,
                    'previous_from' => $previousFrom->toDateString(),
                    'previous_to' => $previousTo->toDateString(),
                ],
                'filters' => [
                    'from' => $from->format('Y-m'),
                    'to' => $to->format('Y-m'),
                    'city' => $filters['city'] ?? null,
                    'status' => $filters['status'] ?? null,
                ],
                'kpis' => $this->kpis($families, $current, $previous, $from, $to, $previousFrom, $previousTo, $user, $filtered ? $familyIds : null),
                'monthly' => $this->monthly($current, $from, $months),
                'status' => [
                    'active' => $families->filter(fn (Family $f) => $f->status === FamilyStatus::Active)->count(),
                    'risk' => $families->filter(fn (Family $f) => $f->status === FamilyStatus::Risk)->count(),
                    'inactive' => $families->filter(fn (Family $f) => $f->status === FamilyStatus::Inactive)->count(),
                ],
                'cities' => $this->cities($families),
                'age_bands' => $this->ageBands($current),
                'weekdays' => $this->weekdays($current),
                'attention' => $this->attention($families, $today),
            ],
        ]);
    }

    /**
     * Indicadores do período, cada um com o valor do período anterior de mesmo tamanho.
     *
     * @param  Collection<int, Family>  $families
     * @param  Collection<int, array{attendance_id: int, date: CarbonImmutable, present: bool, age: int}>  $current
     * @param  Collection<int, array{attendance_id: int, date: CarbonImmutable, present: bool, age: int}>  $previous
     * @param  list<int>|null  $familyIds  Famílias do recorte (null = sem filtro de cidade/situação)
     * @return array<string, int|null>
     */
    private function kpis(
        Collection $families,
        Collection $current,
        Collection $previous,
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $previousFrom,
        CarbonImmutable $previousTo,
        User $user,
        ?array $familyIds,
    ): array {
        $presences = fn (Collection $rows) => $rows->where('present', true)->count();
        $rate = fn (Collection $rows) => AttendanceStats::rate($presences($rows), $rows->count() - $presences($rows));
        $createdBetween = fn (CarbonImmutable $start, CarbonImmutable $end) => $families
            ->filter(fn (Family $f) => $f->created_at !== null && $f->created_at->betweenIncluded($start->startOfDay(), $end->endOfDay()))
            ->count();

        return [
            'families_total' => $families->count(),
            'active_families' => $families->filter(fn (Family $f) => $f->status === FamilyStatus::Active)->count(),
            'new_families' => $createdBetween($from, $to),
            'new_families_previous' => $createdBetween($previousFrom, $previousTo),
            'people_served' => Member::query()
                ->where('participates', true)
                ->whereIn('family_id', $families->pluck('id'))
                ->count(),
            'presences' => $presences($current),
            'presences_previous' => $presences($previous),
            'rate' => $rate($current),
            'rate_previous' => $rate($previous),
            'meetings' => $current->pluck('attendance_id')->unique()->count(),
            'meetings_previous' => $previous->pluck('attendance_id')->unique()->count(),
            'open_alerts' => Alert::query()
                ->visibleTo($user)
                ->whereNull('resolved_at')
                ->when($familyIds !== null, fn ($q) => $q->whereIn('family_id', $familyIds ?? []))
                ->count(),
        ];
    }

    /**
     * Presenças, faltas, encontros e taxa de cada mês do período (do mais antigo ao mais recente).
     *
     * @param  Collection<int, array{attendance_id: int, date: CarbonImmutable, present: bool, age: int}>  $marks
     * @return list<array{month: string, presences: int, absences: int, meetings: int, rate: int|null}>
     */
    private function monthly(Collection $marks, CarbonImmutable $from, int $months): array
    {
        $result = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $from->addMonths($i);
            $rows = $marks->filter(fn (array $m) => $m['date']->isSameMonth($month));
            $presences = $rows->where('present', true)->count();

            $result[] = [
                'month' => $month->format('Y-m'),
                'presences' => $presences,
                'absences' => $rows->count() - $presences,
                'meetings' => $rows->pluck('attendance_id')->unique()->count(),
                'rate' => AttendanceStats::rate($presences, $rows->count() - $presences),
            ];
        }

        return $result;
    }

    /**
     * Famílias por cidade, com a situação de cada uma (maior cidade primeiro).
     *
     * @param  Collection<int, Family>  $families
     * @return list<array{city: string, total: int, active: int, risk: int, inactive: int}>
     */
    private function cities(Collection $families): array
    {
        return array_values(collect(City::cases())
            ->map(function (City $city) use ($families) {
                $inCity = $families->filter(fn (Family $f) => $f->city === $city);

                return [
                    'city' => $city->value,
                    'total' => $inCity->count(),
                    'active' => $inCity->filter(fn (Family $f) => $f->status === FamilyStatus::Active)->count(),
                    'risk' => $inCity->filter(fn (Family $f) => $f->status === FamilyStatus::Risk)->count(),
                    'inactive' => $inCity->filter(fn (Family $f) => $f->status === FamilyStatus::Inactive)->count(),
                ];
            })
            ->sortByDesc('total')
            ->all());
    }

    /**
     * Taxa de presença por faixa etária (idade atual do membro), em ordem de idade.
     *
     * @param  Collection<int, array{attendance_id: int, date: CarbonImmutable, present: bool, age: int}>  $marks
     * @return list<array{band: string, presences: int, absences: int, rate: int|null}>
     */
    private function ageBands(Collection $marks): array
    {
        return array_map(function (array $band) use ($marks) {
            $rows = $marks->filter(fn (array $m) => $m['age'] >= $band['min'] && $m['age'] <= $band['max']);
            $presences = $rows->where('present', true)->count();

            return [
                'band' => $band['label'],
                'presences' => $presences,
                'absences' => $rows->count() - $presences,
                'rate' => AttendanceStats::rate($presences, $rows->count() - $presences),
            ];
        }, self::AGE_BANDS);
    }

    /**
     * Presenças por dia da semana (segunda a domingo).
     *
     * @param  Collection<int, array{attendance_id: int, date: CarbonImmutable, present: bool, age: int}>  $marks
     * @return list<array{day: string, presences: int, meetings: int}>
     */
    private function weekdays(Collection $marks): array
    {
        $days = [];

        foreach ([1, 2, 3, 4, 5, 6, 0] as $dow) {
            $rows = $marks->filter(fn (array $m) => $m['date']->dayOfWeek === $dow);
            $days[] = [
                'day' => self::WEEKDAYS[$dow],
                'presences' => $rows->where('present', true)->count(),
                'meetings' => $rows->pluck('attendance_id')->unique()->count(),
            ];
        }

        return $days;
    }

    /**
     * Famílias que pedem atenção: primeiro as em risco (ainda dá para resgatar), depois as inativas.
     *
     * @param  Collection<int, Family>  $families
     * @return list<array<string, mixed>>
     */
    private function attention(Collection $families, CarbonImmutable $today): array
    {
        return array_values($families
            ->filter(fn (Family $f) => $f->status !== FamilyStatus::Active)
            ->sortBy([
                fn (Family $a, Family $b) => ($a->status === FamilyStatus::Risk ? 0 : 1) <=> ($b->status === FamilyStatus::Risk ? 0 : 1),
                fn (Family $a, Family $b) => $a->last_activity_on <=> $b->last_activity_on,
            ])
            ->take(6)
            ->map(fn (Family $f) => [
                'id' => $f->id,
                'code' => $f->code,
                'name' => $f->name,
                'status' => $f->status->value,
                'city' => $f->city->value,
                'members_count' => (int) $f->members_count,
                'last_attendance_on' => $f->last_attendance_on?->toDateString(),
                'days_without_activity' => (int) $f->last_activity_on->copy()->startOfDay()->diffInDays($today),
            ])
            ->all());
    }
}
