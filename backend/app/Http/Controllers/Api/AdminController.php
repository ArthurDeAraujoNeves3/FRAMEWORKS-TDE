<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityAction;
use App\Enums\City;
use App\Enums\Position;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Mail\AdminInvite;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AlertScanner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Gestão de administradores. Só a coordenação geral convida, edita e desativa.
 */
class AdminController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ]);

        $term = trim((string) ($filters['search'] ?? ''));
        $base = fn () => User::query()->when($term !== '', fn (Builder $q) => $q->where(
            fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"),
        ));

        $admins = $base()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderByRaw('CASE WHEN position = ? THEN 0 ELSE 1 END', [Position::GeneralCoordination->value])
            ->orderBy('name')
            ->get();

        return UserResource::collection($admins)->additional([
            'counts' => [
                'all' => $base()->count(),
                'active' => $base()->where('status', UserStatus::Active)->count(),
                'pending' => $base()->where('status', UserStatus::Pending)->count(),
                'inactive' => $base()->where('status', UserStatus::Inactive)->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('manage-admins');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'position' => ['required', Rule::enum(Position::class)],
            'unit' => ['required', Rule::enum(City::class)],
        ]);

        // Se o e-mail não sair, nada é salvo: o convite pode ser refeito depois.
        $admin = DB::transaction(function () use ($data, $request) {
            $admin = User::create([
                ...$data,
                'status' => UserStatus::Pending,
                'invite_token' => Str::random(64),
                'invited_at' => now(),
            ]);

            ActivityLog::forAccount($admin, ActivityAction::Invited, $request->user());
            $this->sendInvite($admin, $request->user());

            return $admin;
        });

        return (new UserResource($admin))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $admin): UserResource
    {
        Gate::authorize('manage-admins');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($admin->id)],
            'position' => ['required', Rule::enum(Position::class)],
            'unit' => ['required', Rule::enum(City::class)],
        ]);

        $this->ensureNotSelf($request, $admin, 'position', $data['position'] !== $admin->position->value);

        $before = $this->trackedFields($admin);
        $admin->update($data);
        $after = $this->trackedFields($admin);

        $changes = ActivityLog::diff($before, $after);

        if ($changes !== []) {
            ActivityLog::forAccount($admin, ActivityAction::Updated, $request->user(), $changes);
        }

        return new UserResource($admin);
    }

    public function resendInvite(Request $request, User $admin): UserResource
    {
        Gate::authorize('manage-admins');

        if ($admin->status !== UserStatus::Pending) {
            throw ValidationException::withMessages(['admin' => 'Este administrador já aceitou o convite.']);
        }

        DB::transaction(function () use ($admin, $request) {
            $admin->update(['invite_token' => Str::random(64), 'invited_at' => now()]);
            ActivityLog::forAccount($admin, ActivityAction::InviteResent, $request->user());
            // Convite novo: o alerta de "convite pendente" recomeça a contagem
            app(AlertScanner::class)->resolveInvite($admin);
            $this->sendInvite($admin, $request->user());
        });

        return new UserResource($admin);
    }

    public function deactivate(Request $request, User $admin): UserResource
    {
        Gate::authorize('manage-admins');
        $this->ensureNotSelf($request, $admin, 'admin', true);

        $from = $admin->status->value;
        $admin->update(['status' => UserStatus::Inactive, 'invite_token' => null]);
        $admin->tokens()->delete();

        app(AlertScanner::class)->resolveInvite($admin);
        ActivityLog::forAccount($admin, ActivityAction::Deactivated, $request->user(), [
            'status' => ['from' => $from, 'to' => $admin->status->value],
        ]);

        return new UserResource($admin);
    }

    public function activate(Request $request, User $admin): UserResource
    {
        Gate::authorize('manage-admins');

        $from = $admin->status->value;
        $admin->update([
            'status' => $admin->password ? UserStatus::Active : UserStatus::Pending,
            'invite_token' => $admin->password ? null : Str::random(64),
        ]);

        ActivityLog::forAccount($admin, ActivityAction::Activated, $request->user(), [
            'status' => ['from' => $from, 'to' => $admin->status->value],
        ]);

        return new UserResource($admin);
    }

    /**
     * Campos da conta acompanhados no histórico, já como texto.
     *
     * @return array{name: string, email: string, position: string, unit: string}
     */
    private function trackedFields(User $admin): array
    {
        return [
            'name' => $admin->name,
            'email' => $admin->email,
            'position' => $admin->position->value,
            'unit' => $admin->unit->value,
        ];
    }

    /**
     * Impede que a coordenação remova o próprio acesso ou a própria função.
     */
    private function ensureNotSelf(Request $request, User $admin, string $field, bool $changing): void
    {
        if ($changing && $request->user()?->is($admin)) {
            throw ValidationException::withMessages([$field => 'Você não pode alterar o seu próprio acesso.']);
        }
    }

    /**
     * Envia o e-mail de convite. Se o servidor de e-mail falhar, responde 503
     * com uma mensagem clara (e a transação em volta desfaz as alterações).
     */
    private function sendInvite(User $admin, User $invitedBy): void
    {
        // Em desenvolvimento, mostra o link no terminal do `php artisan serve`.
        // O serve pinta essas linhas de cinza; as tags de cor deixam o link em destaque.
        if (app()->isLocal()) {
            $url = AdminInvite::acceptUrl((string) $admin->invite_token);
            file_put_contents('php://stderr', "<fg=green;options=bold>✉ Convite para {$admin->email}:</> <fg=cyan;options=underscore>{$url}</>\n");
        }

        try {
            Mail::to($admin)->send(new AdminInvite($admin, $invitedBy));
        } catch (TransportExceptionInterface $e) {
            Log::error('Falha ao enviar convite de administrador', ['email' => $admin->email, 'error' => $e->getMessage()]);

            throw new HttpResponseException(response()->json([
                'message' => 'Não foi possível enviar o e-mail de convite. Verifique a configuração de e-mail do servidor e tente novamente.',
            ], 503));
        }
    }
}
