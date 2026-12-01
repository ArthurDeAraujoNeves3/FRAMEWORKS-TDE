<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Histórico de alterações (contas, famílias e presenças). Só a coordenação geral vê.
 */
class ActivityLogController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('manage-admins');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
            'type' => ['nullable', Rule::in(['account', 'family'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $logs = ActivityLog::query()
            ->search($filters['search'] ?? null)
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('subject_type', $type))
            ->latest('created_at')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return ActivityLogResource::collection($logs);
    }
}
