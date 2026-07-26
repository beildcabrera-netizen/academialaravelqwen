<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware that invalidates the user session after 8 hours of inactivity.
 *
 * Tracks last activity timestamp in the session. If the difference between
 * now and the last activity exceeds the configured threshold (default 8 hours),
 * the user is logged out and redirected to login.
 *
 * FR-041 compliant: Session timeout enforcement.
 */
class SessionExpiry
{
    /**
     * Maximum session lifetime in seconds (8 hours).
     */
    protected int $maxLifetime = 28800;

    /**
     * Session key used to store the last activity timestamp.
     */
    protected string $lastActivityKey = 'last_activity_at';

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $lastActivity = session($this->lastActivityKey);

            if ($lastActivity && (time() - $lastActivity) > $this->maxLifetime) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sesion expirada por inactividad.',
                    ], 401);
                }

                return redirect()->route('login')->with('error', 'Sesion expirada por inactividad.');
            }

            session([$this->lastActivityKey => time()]);
        }

        return $next($request);
    }
}
