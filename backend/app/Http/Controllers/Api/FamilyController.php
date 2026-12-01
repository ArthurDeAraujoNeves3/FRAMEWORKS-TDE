<?php

namespace App\Http\Controllers\Api;

use App\Actions\SaveFamily;
use App\Enums\ActivityAction;
use App\Enums\FamilyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\FamilyRequest;
use App\Http\Resources\FamilyResource;
use App\Models\ActivityLog;
use App\Models\Family;
use App\Services\AlertScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class FamilyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(FamilyStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'with_attendance' => ['nullable', 'boolean'],
        ]);

        $search = $filters['search'] ?? null;
        $base = fn () => Family::query()->search($search);

        $families = $base()
            ->with('responsible')
            ->withCount('members')
            // Resumo do último encontro (quem veio e quem faltou) para a tela de Frequência
            ->when($request->boolean('with_attendance'), fn ($q) => $q->with(['members', 'latestAttendance.members']))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->withStatus(FamilyStatus::from($status)))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return FamilyResource::collection($families)->additional([
            'counts' => [
                'all' => $base()->count(),
                'active' => $base()->withStatus(FamilyStatus::Active)->count(),
                'risk' => $base()->withStatus(FamilyStatus::Risk)->count(),
                'inactive' => $base()->withStatus(FamilyStatus::Inactive)->count(),
            ],
        ]);
    }

    public function store(FamilyRequest $request, SaveFamily $saveFamily): JsonResponse
    {
        $family = $saveFamily->handle($request->validated());
        ActivityLog::forFamily($family, ActivityAction::FamilyCreated, $request->user());

        return (new FamilyResource($family))->response()->setStatusCode(201);
    }

    public function show(Family $family): FamilyResource
    {
        return new FamilyResource($family->load(['responsible', 'members'])->loadCount('members'));
    }

    public function update(FamilyRequest $request, Family $family, SaveFamily $saveFamily): FamilyResource
    {
        $before = $this->snapshot($family);
        $family = $saveFamily->handle($request->validated(), $family);
        $changes = ActivityLog::diff($before, $this->snapshot($family));

        if ($changes !== []) {
            ActivityLog::forFamily($family, ActivityAction::FamilyUpdated, $request->user(), $changes);
        }

        return new FamilyResource($family);
    }

    public function destroy(Request $request, Family $family): Response
    {
        ActivityLog::forFamily($family, ActivityAction::FamilyDeleted, $request->user());
        $family->delete();

        return response()->noContent();
    }

    /**
     * Reativa uma família inativa ou em risco, reiniciando a contagem de dias.
     */
    public function reactivate(Request $request, Family $family, AlertScanner $alerts): FamilyResource
    {
        $from = $family->status->value;
        $family->update(['last_activity_on' => now()]);

        ActivityLog::forFamily($family, ActivityAction::FamilyReactivated, $request->user(), [
            'status' => ['from' => $from, 'to' => $family->status->value],
        ]);
        $alerts->refreshFamily($family);

        return new FamilyResource($family->load('responsible')->loadCount('members'));
    }

    /**
     * Retrato da família (dados, responsável e membros) para o histórico de alterações.
     *
     * @return array<string, string|null>
     */
    private function snapshot(Family $family): array
    {
        $family->load(['responsible', 'members']);

        return [
            'name' => $family->name,
            'responsible' => $family->responsible?->name,
            'phone' => $family->responsible?->phone,
            'cep' => $family->cep,
            'city' => $family->city->value,
            'street' => $family->street,
            'number' => $family->number,
            'neighborhood' => $family->neighborhood,
            'reference' => $family->reference,
            'members' => $family->members->where('is_responsible', false)->pluck('name')->sort()->implode(', ') ?: null,
        ];
    }
}
