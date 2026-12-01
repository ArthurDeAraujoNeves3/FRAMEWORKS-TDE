<?php

namespace App\Http\Resources;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Member
 */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'relationship' => $this->relationship,
            'birth_date' => $this->birth_date->toDateString(),
            'age' => $this->age(),
            'cpf' => $this->cpf,
            'phone' => $this->phone,
            'education' => $this->education,
            'is_responsible' => $this->is_responsible,
            'participates' => $this->participates,
        ];
    }
}
