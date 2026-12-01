<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $value = $request->user('web')?->getRawOriginal('role');
        $role = is_string($value) ? UserRole::tryFrom($value) : null;

        abort_unless($role !== null && in_array($role->value, $roles, true), 403);

        return $next($request);
    }
}
