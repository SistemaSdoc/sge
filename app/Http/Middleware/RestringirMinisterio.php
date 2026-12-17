<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestringirMinisterio
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web');

        if ($user?->hasRole('ministerio') && ! $request->is('ministerio*', 'logout')) {
            return redirect('/ministerio');
        }

        return $next($request);
    }
}
