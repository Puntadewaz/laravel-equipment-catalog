<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a deactivated account on its next request, so deactivation also ends sessions that are already open.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only an explicit false deactivates. The auth provider always loads the full row, so the column
        // is present for real requests; a model built in memory without the attribute is not treated as inactive.
        if ($user !== null && $user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect('/login')->withErrors([
                'email' => 'Akun Anda dinonaktifkan. Hubungi admin.',
            ]);
        }

        return $next($request);
    }
}
