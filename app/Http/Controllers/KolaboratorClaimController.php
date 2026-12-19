<?php

namespace App\Http\Controllers;

use App\Services\KolaboratorClaimService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KolaboratorClaimController extends Controller
{
    public function respond(Request $request, string $module, int $id)
    {
        $validated = $request->validate([
            'decision' => 'required|in:claimed,rejected',
            'claim_note' => 'nullable|string|max:500',
        ], [
            'decision.required' => 'Keputusan kolaborator wajib dipilih.',
            'decision.in' => 'Keputusan kolaborator tidak valid.',
            'claim_note.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $result = KolaboratorClaimService::respond(
            Auth::user(),
            $module,
            $id,
            $validated['decision'],
            $validated['claim_note'] ?? null
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, 200);
        }

        return back()->with('success', $result['message']);
    }
}
