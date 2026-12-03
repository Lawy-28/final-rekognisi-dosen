<?php

namespace App\Http\Controllers;

use App\Models\SuratTugas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SuratTugasController extends Controller
{
    public function viewSuratTugas()
    {
        return view('dashboard.surat-tugas.surat-tugas');
    }
    
    public function previewSuratTugas(Request $request)
    {
        $data = $request->all();
        return view('dashboard.surat-tugas.preview-surat-tugas', compact('data'));
    }

    public function downloadSuratTugas(Request $request)
    {
        try {
            $data = $request->all();
            $pdf = Pdf::loadView('dashboard.surat-tugas.preview-surat-tugas', compact('data'));

            return $pdf->download('surat-tugas-rekognisi.pdf');
        } catch (\Throwable $e) {
            Log::error('Gagal membuat dokumen PDF surat tugas: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'exception' => get_class($e),
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Terjadi kesalahan saat membuat dokumen PDF surat tugas. Silakan coba lagi.',
                ], 500);
            }

            return redirect()->back()->with('error', 'Terjadi kesalahan saat membuat dokumen PDF surat tugas. Silakan coba lagi.');
        }
    }
}
