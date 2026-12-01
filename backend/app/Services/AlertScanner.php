<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Enums\FamilyStatus;
use App\Enums\UserStatus;
use App\Models\Alert;
use App\Models\Attendance;
use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Gera e resolve as notificações do sistema a partir dos dados atuais.
 * Não depende de tarefa agendada: roda quando alguém abre o sistema (no máximo
 * a cada `bloom.alerts.scan_every_minutes`) e logo após cada presença registrada.
 */
class AlertScanner
{
    /**
     * Roda a verificação completa se a última foi há mais tempo que o intervalo configurado.
     */
    public function scanIfDue(): void
    {
        $seconds = max(1, (int) config('bloom.alerts.scan_every_minutes', 5)) * 60;

        if (Cache::add('alerts:last-scan', now()->toIso8601String(), $seconds)) {
            $this->scan();
        }
    }

    public function scan(): void
    {
        $this->scanFamilyStatus();
        $this->scanInvites();

        Family::query()->has('attendances')->each(fn (Family $family) => $this->checkAbsences($family));
    }

    /**
     * Alerta para cada membro que faltou N encontros seguidos; resolve quando ele volta.
     */
    public function checkAbsences(Family $family): void
    {
        $limit = max(1, (int) config('bloom.alerts.absence_streak', 3));

        $attendances = $family->attendances()
            ->with('members')
            ->orderByDesc('date')
            ->limit(60)
            ->get();

        $participants = $family->members()->where('participates', true)->get();

        foreach ($participants as $member) {
            [$count, $lastAbsence, $streakStart] = $this->absenceStreak($member, $attendances);

            if ($count >= $limit && $lastAbsence && $streakStart) {
                Alert::raise(
                    AlertType::AbsenceStreak,
                    "absence_streak:{$member->id}:{$streakStart}",
                    "{$member->name} faltou {$count} encontros seguidos",
                    "{$family->name} · última falta em ".date('d/m/Y', (int) strtotime($lastAbsence)).
                        '. Vale entrar em contato com a família para entender o motivo.',
                    ['family_id' => $family->id, 'member_id' => $member->id],
                );
            } else {
                $this->resolve(Alert::query()->where('type', AlertType::AbsenceStreak)->where('member_id', $member->id));
            }
        }
    }

    /**
     * Resolve os alertas de risco/inatividade de uma família que voltou a ficar ativa.
     */
    public function refreshFamily(Family $family): void
    {
        if ($family->status === FamilyStatus::Active) {
            $this->resolve(Alert::query()
                ->whereIn('type', [AlertType::FamilyRisk, AlertType::FamilyInactive])
                ->where('family_id', $family->id));
        }
    }

    /**
     * Avisa a coordenação que um convite foi aceito e encerra o alerta de convite pendente.
     */
    public function inviteAccepted(User $user): void
    {
        Alert::raise(
            AlertType::InviteAccepted,
            "invite_accepted:{$user->id}",
            "{$user->name} aceitou o convite",
            "{$user->position->value} · {$user->unit->value}. A conta já está ativa e pode acessar o painel.",
            ['user_id' => $user->id],
        );

        $this->resolve(Alert::query()->where('type', AlertType::InvitePending)->where('user_id', $user->id));
    }

    /**
     * Encerra o alerta de convite pendente (ex.: convite reenviado ou conta desativada).
     */
    public function resolveInvite(User $user): void
    {
        $this->resolve(Alert::query()->where('type', AlertType::InvitePending)->where('user_id', $user->id));
    }

    private function scanFamilyStatus(): void
    {
        $open = [];

        foreach ([FamilyStatus::Risk, FamilyStatus::Inactive] as $status) {
            Family::query()->withStatus($status)->each(function (Family $family) use ($status, &$open) {
                $since = $family->last_activity_on;
                $days = (int) $since->copy()->startOfDay()->diffInDays(now()->startOfDay());
                $type = $status === FamilyStatus::Risk ? AlertType::FamilyRisk : AlertType::FamilyInactive;
                $key = "{$type->value}:{$family->id}:{$since->toDateString()}";

                Alert::raise(
                    $type,
                    $key,
                    $status === FamilyStatus::Risk
                        ? "{$family->name} está em risco de evasão"
                        : "{$family->name} ficou inativa",
                    $status === FamilyStatus::Risk
                        ? "Sem presença há {$days} dias (desde {$since->format('d/m/Y')}). Considere uma busca ativa: ligação, mensagem ou visita."
                        : "Sem presença há {$days} dias (desde {$since->format('d/m/Y')}). Se a família voltar a participar, reative-a no painel.",
                    ['family_id' => $family->id],
                );
                $open[] = $key;
            });
        }

        $this->resolve(Alert::query()
            ->whereIn('type', [AlertType::FamilyRisk, AlertType::FamilyInactive])
            ->whereNotIn('key', $open));
    }

    private function scanInvites(): void
    {
        $days = max(1, (int) config('bloom.alerts.invite_pending_days', 7));
        $open = [];

        User::query()
            ->where('status', UserStatus::Pending)
            ->where('invited_at', '<=', now()->subDays($days))
            ->each(function (User $user) use (&$open) {
                $invitedAt = $user->invited_at;
                if ($invitedAt === null) {
                    return;
                }

                $key = "invite_pending:{$user->id}:{$invitedAt->timestamp}";
                $elapsed = (int) $invitedAt->copy()->startOfDay()->diffInDays(now()->startOfDay());

                Alert::raise(
                    AlertType::InvitePending,
                    $key,
                    "Convite de {$user->name} sem resposta",
                    "Enviado há {$elapsed} dias para {$user->email}. Reenvie o convite se a pessoa não recebeu o e-mail.",
                    ['user_id' => $user->id],
                );
                $open[] = $key;
            });

        $this->resolve(Alert::query()->where('type', AlertType::InvitePending)->whereNotIn('key', $open));
    }

    /**
     * Faltas seguidas mais recentes do membro: [quantidade, data da última falta, data da primeira falta].
     * Encontros em que o membro não estava na chamada (ex.: ainda não participava) são ignorados.
     *
     * @param  Collection<int, Attendance>  $attendances  Mais recentes primeiro.
     * @return array{0: int, 1: string|null, 2: string|null}
     */
    private function absenceStreak(Member $member, Collection $attendances): array
    {
        $count = 0;
        $last = null;
        $start = null;

        foreach ($attendances as $attendance) {
            $row = $attendance->members->firstWhere('id', $member->id);
            if ($row === null) {
                continue;
            }

            if ((bool) $row->getRelationValue('pivot')->present) {
                break;
            }

            $count++;
            $last ??= $attendance->date->toDateString();
            $start = $attendance->date->toDateString();
        }

        return [$count, $last, $start];
    }

    /**
     * @param  Builder<Alert>  $query
     */
    private function resolve($query): void
    {
        $query->whereNull('resolved_at')->update(['resolved_at' => now()]);
    }
}
