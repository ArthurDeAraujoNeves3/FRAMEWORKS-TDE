<?php

namespace App\Http\Controllers\Api;

use App\Enums\AlertType;
use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Models\Alert;
use App\Models\User;
use App\Services\AlertScanner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Central de notificações: alertas de faltas, evasão e convites, com leitura por usuário.
 */
class AlertController extends Controller
{
    public function index(Request $request, AlertScanner $scanner): AnonymousResourceCollection
    {
        $scanner->scanIfDue();

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['unread', 'open', 'resolved', 'all'])],
            'type' => ['nullable', Rule::enum(AlertType::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $alerts = Alert::query()
            ->visibleTo($user)
            ->with('family')
            ->withExists(['readers as is_read' => fn (Builder $q) => $q->whereKey($user->id)])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['status'] ?? 'open', fn (Builder $q, string $status) => match ($status) {
                'unread' => $q->unreadBy($user),
                'open' => $q->whereNull('resolved_at'),
                'resolved' => $q->whereNotNull('resolved_at'),
                default => $q,
            })
            ->latest('updated_at')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return AlertResource::collection($alerts)->additional([
            'unread' => Alert::query()->visibleTo($user)->unreadBy($user)->count(),
        ]);
    }

    public function unreadCount(Request $request, AlertScanner $scanner): JsonResponse
    {
        $scanner->scanIfDue();

        /** @var User $user */
        $user = $request->user();

        return response()->json(['unread' => Alert::query()->visibleTo($user)->unreadBy($user)->count()]);
    }

    public function markRead(Request $request, Alert $alert): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(Alert::query()->visibleTo($user)->whereKey($alert->id)->exists(), 404);

        $alert->readers()->syncWithoutDetaching([$user->id => ['read_at' => now()]]);

        return response()->json(['unread' => Alert::query()->visibleTo($user)->unreadBy($user)->count()]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $now = now();
        $rows = Alert::query()->visibleTo($user)->unreadBy($user)->pluck('id')
            ->map(fn (int $id) => ['alert_id' => $id, 'user_id' => $user->id, 'read_at' => $now])
            ->all();

        DB::table('alert_reads')->insertOrIgnore($rows);

        return response()->json(['unread' => 0]);
    }
}
