<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse every signed-in request from a suspended account, so suspension takes
 * effect on all endpoints even if one forgets its own status check.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user !== null && $user->account_status !== 'active', 403, 'This account is not active.');

        return $next($request);
    }
}
