<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CashSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        $hasOpenSession = \App\Shared\Models\CashSession::where('user_id', $user->id)
            ->where('status', 'open')
            ->exists();

        if (! $hasOpenSession) {
            return response()->json([
                'success' => false,
                'message' => 'No tiene una sesión de caja abierta. Debe abrir una sesión para continuar.',
                'error' => 'cash_session_required',
            ], 422);
        }

        return $next($request);
    }
}
