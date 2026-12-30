<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * [FITUR: AKSES] Bandingkan peran akun dengan syarat grup atau parameter role di URL. Jika berbeda, kembalikan 403.
     *
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        $role = $requiredRole ?? $request->route('role');

        abort_unless($role !== null && $request->user()?->role?->value === $role, 403);

        return $next($request);
    }
}
