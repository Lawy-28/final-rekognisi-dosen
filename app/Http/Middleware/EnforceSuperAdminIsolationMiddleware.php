<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSuperAdminIsolationMiddleware
{
    /**
     * Saat akun Admin khusus sedang berada dalam mode Super Admin,
     * cegah akses ke halaman/endpoint operasional Admin dan arahkan ke Dashboard Super Admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->isInSuperAdminMode()) {
            if (
                ! $request->is('super-admin') &&
                ! $request->is('super-admin/*') &&
                ! $request->is('account/switch-mode') &&
                ! $request->is('logout') &&
                ! $request->is('session-status') &&
                ! $request->is('up')
            ) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'message' => 'Akses operasional tidak tersedia dalam mode Super Admin. Beralih ke mode Admin terlebih dahulu.',
                        'redirect' => route('super-admin.dashboard'),
                    ], 403);
                }

                return redirect()->route('super-admin.dashboard');
            }
        }

        return $next($request);
    }
}
