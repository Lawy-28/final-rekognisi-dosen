<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class InteractiveTutorialController extends Controller
{
    public const ALLOWED_TOUR_IDS = ['onboarding', 'pengisian-rekognisi'];

    /**
     * Simpan status penyelesaian/lewati Onboarding Tutorial untuk akun yang sedang login.
     * - Tidak menerima user_id dari request (anti-IDOR).
     * - Menolak mode Super Admin.
     * - Hanya memperbolehkan penyimpanan dalam sesi onboarding otomatis yang sah
     *   (diverifikasi lewat server-side session marker terikat pada Auth::id()).
     * - Fail-closed bila kolom migrasi belum tersedia (tidak melempar HTTP 500).
     */
    public function updateStatus(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Autentikasi diperlukan.',
            ], 401);
        }

        if ($user->isInSuperAdminMode()) {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint tutorial operasional tidak tersedia pada mode Super Admin.',
            ], 403);
        }

        if (!User::hasInteractiveTutorialColumns()) {
            return response()->json([
                'success' => false,
                'code' => 'schema_unavailable',
                'message' => 'Status panduan belum dapat disimpan karena struktur database belum diperbarui.',
            ], 503);
        }

        if (!$user->isEligibleForAutoInteractiveTutorial()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak termasuk dalam rangkaian onboarding otomatis.',
            ], 403);
        }

        $activeOnboardingUserId = $request->session()->get(User::ONBOARDING_SESSION_MARKER);
        if ($activeOnboardingUserId === null || (int) $activeOnboardingUserId !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Penyimpanan status hanya diperbolehkan dalam sesi onboarding otomatis yang sah.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    User::INTERACTIVE_TUTORIAL_STATUS_COMPLETED,
                    User::INTERACTIVE_TUTORIAL_STATUS_SKIPPED,
                ]),
            ],
            'tour_id' => [
                'nullable',
                'string',
                Rule::in(self::ALLOWED_TOUR_IDS),
            ],
        ], [
            'status.required' => 'Status tutorial wajib diisi.',
            'status.in' => 'Status tutorial hanya boleh bernilai completed atau skipped.',
            'tour_id.in' => 'Identifier tutorial tidak dikenali.',
        ]);

        try {
            $user->markInteractiveTutorialStatus($validated['status']);
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan status onboarding tutorial: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'status' => $validated['status'],
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan status panduan ke database. Silakan coba kembali.',
            ], 500);
        }

        $request->session()->forget('auto_interactive_tutorial_pending');
        $request->session()->forget(User::ONBOARDING_SESSION_MARKER);

        return response()->json([
            'success' => true,
            'status' => $user->interactive_tutorial_status,
            'completed_at' => $user->interactive_tutorial_completed_at?->toIso8601String(),
        ], 200);
    }
}
