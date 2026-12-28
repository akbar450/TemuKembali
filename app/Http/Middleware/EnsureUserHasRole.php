<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasRole(...$roles)) {
            if ($user) {
                AuditLog::record(
                    action: 'akses_ditolak',
                    description: "Akses ditolak untuk peran '{$user->role}' ke {$request->method()} /{$request->path()}.",
                    targetType: 'RBAC',
                    actor: $user,
                    actorEmail: $user->email,
                    request: $request,
                );
            }

            abort(403, 'Anda tidak memiliki hak akses untuk melakukan aksi ini.');
        }

        return $next($request);
    }
}
