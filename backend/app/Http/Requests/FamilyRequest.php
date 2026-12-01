<?php

namespace App\Http\Requests;

use App\Enums\City;
use App\Enums\Education;
use App\Enums\Relationship;
use App\Rules\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remove máscaras de CEP, CPF e telefone antes de validar.
     */
    protected function prepareForValidation(): void
    {
        $digits = fn (mixed $value) => is_string($value) ? preg_replace('/\D/', '', $value) : $value;

        $responsible = $this->input('responsible');
        if (is_array($responsible)) {
            $responsible['cpf'] = $digits($responsible['cpf'] ?? null);
            $responsible['phone'] = $digits($responsible['phone'] ?? null);
        }

        $members = $this->input('members');
        if (is_array($members)) {
            $members = array_map(function ($member) use ($digits) {
                if (is_array($member)) {
                    $member['cpf'] = $digits($member['cpf'] ?? null) ?: null;
                }

                return $member;
            }, $members);
        }

        $this->merge(array_filter([
            'cep' => $digits($this->input('cep')),
            'responsible' => $responsible,
            'members' => $members,
        ], fn ($value) => $value !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $memberRelationships = array_values(array_diff(Relationship::values(), [Relationship::Responsible->value]));

        return [
            'name' => ['nullable', 'string', 'max:100'],
            'cep' => ['required', 'digits:8'],
            'city' => ['required', Rule::in(City::values())],
            'street' => ['required', 'string', 'max:150'],
            'number' => ['required', 'string', 'max:20'],
            'neighborhood' => ['required', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:150'],

            'responsible' => ['required', 'array'],
            'responsible.name' => ['required', 'string', 'max:150'],
            'responsible.cpf' => ['required', new Cpf],
            'responsible.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'responsible.phone' => ['required', 'digits_between:10,11'],
            'responsible.participates' => ['sometimes', 'boolean'],

            'members' => ['present', 'array', 'max:30'],
            'members.*.id' => ['nullable', 'integer'],
            'members.*.name' => ['required', 'string', 'max:150'],
            'members.*.relationship' => ['required', Rule::in($memberRelationships)],
            'members.*.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'members.*.cpf' => ['nullable', new Cpf],
            'members.*.education' => ['nullable', Rule::in(Education::values())],
            'members.*.participates' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'responsible.name' => 'nome do responsável',
            'responsible.cpf' => 'CPF do responsável',
            'responsible.birth_date' => 'nascimento do responsável',
            'responsible.phone' => 'telefone',
            'members.*.name' => 'nome do membro',
            'members.*.relationship' => 'parentesco',
            'members.*.birth_date' => 'data de nascimento',
            'members.*.cpf' => 'CPF',
            'members.*.education' => 'escolaridade',
        ];
    }
}
