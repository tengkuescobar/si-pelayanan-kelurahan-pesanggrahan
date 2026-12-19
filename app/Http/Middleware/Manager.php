<?php

namespace App\Http\Middleware;

class Manager
{
    public function handle($request, \Closure $next)
    {
        $u = $request->user();
        abort_unless($u && $u->is_active && $u->role === 'petugas' && $u->can_manage, 403);

        return $next($request);
    }
}
