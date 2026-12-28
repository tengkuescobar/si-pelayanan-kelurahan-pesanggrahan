<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        if ($u && (! $u->is_active || $u->awaitingApproval())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/masuk')->with('error', 'Akun dinonaktifkan. Silakan hubungi petugas.');
        }
        if ($roles) {
            abort_unless($u && in_array($u->role, $roles, true), 403);
        }

        $response = $next($request);
        if ($u || $request->user()) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }
}
