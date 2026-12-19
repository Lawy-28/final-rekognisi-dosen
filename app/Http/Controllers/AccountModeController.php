<?php

namespace App\Http\Controllers;

use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountModeController extends Controller
{
    /**
     * Berpindah mode akses antara Admin dan Super Admin tanpa logout/login ulang.
     */
    public function switchMode(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->canAccessSuperAdmin()) {
            SecurityAuditService::logAccessDenied($request, $user, ['super_admin']);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Anda tidak memiliki izin untuk berpindah mode.'], 403);
            }
            abort(403, 'Anda tidak memiliki izin untuk berpindah mode.');
        }

        $validated = $request->validate([
            'mode' => 'required|string|in:admin,super_admin',
        ]);

        $previousMode = $user->activeMode();
        $targetMode = $validated['mode'];

        // Pertahankan sesi aktif tanpa invalidate() agar tetap kompatibel dengan SingleSessionMiddleware
        $request->session()->put('active_mode', $targetMode);

        if ($previousMode !== $targetMode) {
            SecurityAuditService::logModeSwitch($request, $user, $previousMode, $targetMode);
        }

        $redirectUrl = $targetMode === 'super_admin'
            ? route('super-admin.dashboard')
            : route('home');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $targetMode === 'super_admin'
                    ? 'Berhasil beralih ke mode Super Admin.'
                    : 'Berhasil kembali ke mode Admin.',
                'active_mode' => $targetMode,
                'redirect' => $redirectUrl,
            ], 200);
        }

        return redirect()->to($redirectUrl);
    }
}
