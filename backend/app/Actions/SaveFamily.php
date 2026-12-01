<?php

namespace App\Actions;

use App\Enums\Relationship;
use App\Models\Family;
use Illuminate\Support\Facades\DB;

/**
 * Cria ou atualiza uma família com o responsável e os demais membros.
 */
class SaveFamily
{
    /**
     * @param  array<string, mixed>  $data  Dados validados por FamilyRequest.
     */
    public function handle(array $data, ?Family $family = null): Family
    {
        return DB::transaction(function () use ($data, $family) {
            /** @var array{name: string, cpf: string, birth_date: string, phone: string, participates?: bool} $responsible */
            $responsible = $data['responsible'];

            $attributes = [
                'name' => filled($data['name'] ?? null) ? $data['name'] : Family::nameFromResponsible($responsible['name']),
                'cep' => $data['cep'],
                'city' => $data['city'],
                'street' => $data['street'],
                'number' => $data['number'],
                'neighborhood' => $data['neighborhood'],
                'reference' => $data['reference'] ?? null,
            ];

            $family ??= new Family;
            $family->fill($attributes)->save();

            $family->responsible()->updateOrCreate(['is_responsible' => true], [
                'name' => $responsible['name'],
                'cpf' => $responsible['cpf'],
                'birth_date' => $responsible['birth_date'],
                'phone' => $responsible['phone'],
                'relationship' => Relationship::Responsible->value,
                'participates' => $responsible['participates'] ?? true,
            ]);

            $this->syncMembers($family, $data['members'] ?? []);

            return $family->load(['responsible', 'members'])->loadCount('members');
        });
    }

    /**
     * Atualiza os membros enviados, cria os novos e remove os que saíram.
     *
     * @param  array<int, array<string, mixed>>  $members
     */
    private function syncMembers(Family $family, array $members): void
    {
        $existing = $family->members()->where('is_responsible', false)->get()->keyBy('id');
        $keep = [];

        foreach ($members as $member) {
            $attributes = [
                'name' => $member['name'],
                'relationship' => $member['relationship'],
                'birth_date' => $member['birth_date'],
                'cpf' => $member['cpf'] ?? null,
                'education' => $member['education'] ?? null,
                'participates' => $member['participates'] ?? true,
                'is_responsible' => false,
            ];

            $current = isset($member['id']) ? $existing->get($member['id']) : null;

            if ($current) {
                $current->update($attributes);
                $keep[] = $current->id;
            } else {
                $keep[] = $family->members()->create($attributes)->id;
            }
        }

        $family->members()
            ->where('is_responsible', false)
            ->whereNotIn('id', $keep)
            ->delete();
    }
}
