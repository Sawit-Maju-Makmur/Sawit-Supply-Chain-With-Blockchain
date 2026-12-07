<?php

namespace App\Http\Middleware;

use App\Services\RoleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian di route: EnsureUserHasRole::class.':management,sustainability_officer'
 * (tidak perlu didaftarkan sebagai alias, jadi cocok di semua versi Laravel).
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $roleService = new RoleService();
        $role = $roleService->resolveRole($user);

        abort_unless($role !== null && in_array($role, $roles, true), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }

    /** @deprecated Use App\Services\RoleService::resolveRole() instead. */
    public static function roleOf($user): ?string
    {
        return (new RoleService())->resolveRole($user);
    }
}

