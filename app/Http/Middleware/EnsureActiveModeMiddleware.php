<?php

namespace App\Http\Middleware;

use App\Services\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveModeMiddleware
{
    /**
     * Memastikan pengguna berada pada mode akses yang diizinkan (misal: mode:super_admin).
     */
    public function handle(Request $request, Closure $next, string $requiredMode): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('msg', 'Anda harus login terlebih dahulu.');
        }

        $user = Auth::user();

        if ($requiredMode === 'super_admin') {
            if (! $user->canAccessSuperAdmin()) {
                SecurityAuditService::logAccessDenied($request, $user, ['super_admin']);
                abort(403, 'Anda tidak memiliki hak akses Super Admin.');
            }

            if (! $user->isInSuperAdminMode()) {
                SecurityAuditService::logAccessDenied($request, $user, ['super_admin_mode']);
                abort(403, 'Anda sedang berada di mode Admin. Silakan beralih ke mode Super Admin untuk mengakses halaman ini.');
            }
        }

        return $next($request);
    }
}
