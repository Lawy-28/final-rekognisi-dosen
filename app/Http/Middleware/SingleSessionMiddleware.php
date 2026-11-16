<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SingleSessionMiddleware
{
    /**
     * Pastikan satu akun hanya aktif di satu perangkat/browser pada satu waktu.
     * Jika pengguna login di perangkat/browser baru, sesi di perangkat lama otomatis diputus.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            // 1. Pemeriksaan Batas Waktu Absolut (Absolute Timeout: 8 jam = 28.800 detik)
            $loginTime = $request->session()->get('login_time');
            $absoluteTimeout = 8 * 60 * 60; // 8 jam

            if ($loginTime && (now()->timestamp - $loginTime > $absoluteTimeout)) {
                $userId = Auth::id();
                if ($userId) {
                    Cache::forget('active_session_user_' . $userId);
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = 'Sesi Anda telah berakhir karena telah mencapai batas waktu maksimal (8 jam). Silakan login kembali.';

                if ($request->expectsJson() || $request->ajax() || $request->is('session-status')) {
                    return response()->json([
                        'active' => false,
                        'reason' => 'absolute_timeout',
                        'message' => $message,
                    ], 401);
                }

                return redirect()->route('login')->with('msg', $message);
            }

            $userId = Auth::id();
            $currentSessionId = $request->session()->getId();
            $activeSessionId = Cache::get('active_session_user_' . $userId);

            if ($activeSessionId !== null && $activeSessionId !== $currentSessionId) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = 'Sesi Anda telah berakhir karena akun ini login di perangkat atau browser lain.';

                if ($request->expectsJson() || $request->ajax() || $request->is('session-status')) {
                    return response()->json([
                        'active' => false,
                        'reason' => 'logged_in_elsewhere',
                        'message' => $message,
                    ], 401);
                }

                return redirect()->route('login')->with('msg', $message);
            }
        }

        return $next($request);
    }
}
