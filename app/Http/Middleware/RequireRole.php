<?php

namespace App\Http\Middleware;

use App\Exceptions\BusinessRule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_if($user === null, 401);

        if ($user->suspended_at) {
            throw new BusinessRule('ACCOUNT_SUSPENDED', 'La cuenta está suspendida.', 403);
        }

        abort_if($roles !== [] && ! in_array($user->role_code->value, $roles, true), 403);

        return $next($request);
    }
}
