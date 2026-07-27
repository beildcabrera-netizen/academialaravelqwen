<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Shared\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        if (! $user->is_active || ! $user->can_login) {
            throw ValidationException::withMessages([
                'email' => ['Su cuenta está desactivada o no tiene acceso.'],
            ]);
        }

        $user->update(['last_login_at' => now()]);

        $token = $user->createToken('auth-token')->plainTextToken;
        $request->session()->regenerate();
        $request->session()->put('user_id', $user->id);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->formatUser($user),
                'token' => $token,
            ],
            'message' => 'Sesi��n iniciada exitosamente',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Sesi��n cerrada exitosamente',
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => $this->formatUser($user),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'person_id' => $user->person_id,
            'email' => $user->email,
            'role' => $user->role,
            'can_force_close_cash' => $user->can_force_close_cash,
            'can_approve_discounts' => $user->can_approve_discounts,
            'can_login' => $user->can_login,
            'last_login_at' => $user->last_login_at?->format('Y-m-d\TH:i:s'),
            'person' => [
                'id' => $user->person->id,
                'first_name' => $user->person->first_name,
                'last_name' => $user->person->last_name,
                'ci' => $user->person->ci,
                'phone' => $user->person->phone,
                'birth_date' => $user->person->birth_date?->format('Y-m-d\TH:i:s'),
            ],
        ];
    }
}
