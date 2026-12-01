<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityAction;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AlertScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Aceite de convite: o administrador convidado define a própria senha.
 */
class InviteController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $user = $this->findPending($token);

        return response()->json(['data' => ['name' => $user->name, 'email' => $user->email]]);
    }

    public function accept(Request $request, string $token, AlertScanner $alerts): JsonResponse
    {
        $user = $this->findPending($token);

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(), 'min:8'],
        ]);

        $user->update([
            'password' => $data['password'],
            'status' => UserStatus::Active,
            'invite_token' => null,
            'last_login_at' => now(),
        ]);

        // Quem aceita é a própria pessoa convidada
        ActivityLog::forAccount($user, ActivityAction::InviteAccepted, $user);
        $alerts->inviteAccepted($user);

        return response()->json([
            'token' => $user->createToken('painel')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    private function findPending(string $token): User
    {
        return User::where('invite_token', $token)->where('status', UserStatus::Pending)->firstOrFail();
    }
}
