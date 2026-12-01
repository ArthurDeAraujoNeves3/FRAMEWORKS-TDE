<?php

namespace App\Http\Resources;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActivityLog
 */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action->value,
            'action_label' => $this->action->label(),
            'subject' => [
                'type' => $this->subject_type,
                'id' => $this->subject_id,
                'name' => $this->subject_name,
                'detail' => $this->subject_detail,
            ],
            'actor' => $this->actor_name === null ? null : ['id' => $this->actor_id, 'name' => $this->actor_name],
            'changes' => $this->changes,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
