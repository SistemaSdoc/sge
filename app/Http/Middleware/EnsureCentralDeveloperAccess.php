<?php

namespace App\Http\Middleware;

use App\Models\Central\User as CentralUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralDeveloperAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            ! tenancy()->initialized
                && in_array($request->getHost(), config('tenancy.central_domains', []), true),
            404,
        );

        $user = $request->user('web');

        abort_unless(
            $user instanceof CentralUser
                && $user->hasAnyRole(['SuperAdmin', 'Developer']),
            403,
        );

        return $next($request);
    }
}
