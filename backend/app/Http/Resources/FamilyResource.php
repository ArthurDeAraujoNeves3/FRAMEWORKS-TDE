<?php

namespace App\Http\Resources;

use App\Models\Family;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Family
 */
class FamilyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'public_token' => $this->public_token,
            'members_count' => $this->whenCounted('members'),
            'responsible' => $this->whenLoaded('responsible', fn () => $this->responsible ? [
                'name' => $this->responsible->name,
                'phone' => $this->responsible->phone,
            ] : null),
            'cep' => $this->cep,
            'city' => $this->city->value,
            'street' => $this->street,
            'number' => $this->number,
            'neighborhood' => $this->neighborhood,
            'reference' => $this->reference,
            'last_attendance_on' => $this->last_attendance_on?->toDateString(),
            'last_attendance' => $this->when(
                $this->relationLoaded('latestAttendance') && $this->relationLoaded('members'),
                fn () => $this->lastAttendanceSummary(),
            ),
            'created_at' => $this->created_at?->toDateString(),
            'members' => MemberResource::collection($this->whenLoaded('members')),
        ];
    }

    /**
     * Membros do último encontro, marcando quem esteve presente.
     * Inclui quem participa das atividades e quem foi marcado presente naquele dia.
     *
     * @return array{date: string, present: int, total: int, members: list<array{id: int, name: string, present: bool}>}|null
     */
    private function lastAttendanceSummary(): ?array
    {
        $attendance = $this->latestAttendance;

        if ($attendance === null) {
            return null;
        }

        $presentIds = $attendance->members
            ->filter(fn (Member $member) => (bool) $member->getRelationValue('pivot')->present)
            ->pluck('id')
            ->all();

        $members = array_values($this->members
            ->filter(fn (Member $member) => $member->participates || in_array($member->id, $presentIds, true))
            ->map(fn (Member $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'present' => in_array($member->id, $presentIds, true),
            ])
            ->all());

        return [
            'date' => $attendance->date->toDateString(),
            'present' => count(array_filter($members, fn (array $member) => $member['present'])),
            'total' => count($members),
            'members' => $members,
        ];
    }
}
