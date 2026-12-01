<?php

namespace App\Http\Resources;

use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Alert
 */
class AlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'severity' => $this->type->severity(),
            'title' => $this->title,
            'message' => $this->message,
            'family' => $this->family ? ['id' => $this->family->id, 'name' => $this->family->name, 'code' => $this->family->code] : null,
            'user_id' => $this->user_id,
            'is_read' => (bool) ($this->is_read ?? false),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
