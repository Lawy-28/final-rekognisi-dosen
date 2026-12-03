<?php

namespace App\Http\Controllers;

use App\Models\SumberDaya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SumberDayaController extends Controller
{

    public function viewPageSumberDaya()
    {
        $fileSumberDaya = SumberDaya::all();   

        return view('dashboard.sumber-daya.sumber-daya', compact('fileSumberDaya'));
    }

    public function uploadSumberDaya(Request $request)
    {
        $request->validate([
            'namaFile' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,docx,ppt,xlsx,xls,jpg,jpeg,png|max:2048',
        ]);

        $file = $request->file('file');
        $fileSize = $file->getSize();
        $fileName = $request->namaFile . '-' . time() . '.' . $file->getClientOriginalExtension();
        $filePath = 'storage/file/file-rekognisi/' . $fileName;
        $targetDir = public_path(path: 'storage/file/file-rekognisi');
        $movedFullPath = null;

        try {
            if (Storage::exists($filePath)) {
                Storage::delete($filePath);
            }

            $file->move($targetDir, $fileName);
            $movedFullPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;

            $tipe = 'none';
            if ($file->getClientMimeType() == 'application/pdf') {
                $tipe = 'pdf';
            } elseif ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
                $tipe = 'docx';
            } elseif ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
                $tipe = 'xlsx';
            } elseif (
                $file->getClientMimeType() == 'image/jpeg' ||
                $file->getClientMimeType() == 'image/png' ||
                $file->getClientMimeType() == 'image/jpg'
            ) {
                $tipe = 'gambar';
            }

            SumberDaya::create([
                'file_path' => $filePath,
                'nama_file' => $fileName,
                'tipe' => $tipe,
                'size' => $fileSize,
                'uploaded_at' => now(),
            ]);

            return response()->json(['success' => 'File rekognisi berhasil diunggah.'], 200);
        } catch (\Throwable $e) {
            if ($movedFullPath !== null && is_file($movedFullPath)) {
                try {
                    if (!@unlink($movedFullPath)) {
                        Log::warning('Gagal membersihkan file orphan sumber daya setelah kegagalan penyimpanan database.', [
                            'file_path' => $filePath,
                            'user_id' => Auth::id(),
                        ]);
                    }
                } catch (\Throwable $cleanupException) {
                    Log::warning('Exception saat membersihkan file orphan sumber daya: ' . $cleanupException->getMessage(), [
                        'file_path' => $filePath,
                        'user_id' => Auth::id(),
                        'exception' => get_class($cleanupException),
                    ]);
                }
            }

            Log::error('Gagal mengunggah berkas sumber daya: ' . $e->getMessage(), [
                'nama_file' => $fileName,
                'user_id' => Auth::id(),
                'exception' => get_class($e),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat mengunggah berkas sumber daya. Silakan coba lagi.',
            ], 500);
        }
    }

    function deleteSumberDaya($id)
    {
        $file_rekognisi = SumberDaya::find($id);
        if (!$file_rekognisi) {
            return response()->json(['error' => 'File tidak ditemukan atau telah dihapus.'], 404);
        }

        $relativePath = $file_rekognisi->file_path;
        $filePath = public_path($relativePath);

        DB::beginTransaction();
        try {
            $file_rekognisi->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menghapus data sumber daya dari database: ' . $e->getMessage(), [
                'sumber_daya_id' => $id,
                'user_id' => Auth::id(),
                'exception' => get_class($e),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat menghapus berkas sumber daya. Silakan coba lagi.',
            ], 500);
        }

        // Hapus file fisik setelah transaksi database berhasil di-commit
        if (is_file($filePath)) {
            try {
                if (!@unlink($filePath)) {
                    Log::warning('Gagal menghapus file fisik sumber daya setelah commit database.', [
                        'sumber_daya_id' => $id,
                        'file_path' => $relativePath,
                        'user_id' => Auth::id(),
                    ]);
                }
            } catch (\Throwable $fileException) {
                Log::warning('Exception saat menghapus file fisik sumber daya setelah commit database: ' . $fileException->getMessage(), [
                    'sumber_daya_id' => $id,
                    'file_path' => $relativePath,
                    'user_id' => Auth::id(),
                    'exception' => get_class($fileException),
                ]);
            }
        }

        return response()->json(['success' => 'File rekognisi berhasil dihapus.'], 200);
    }

    public function downloadSumberDaya($id)
    {
        $file_rekognisi = SumberDaya::find($id);
        if (!$file_rekognisi) {
            return response()->json(['error' => 'Data file tidak ditemukan.'], 404);
        }

        $filePath = public_path($file_rekognisi->file_path);

        if (is_file($filePath)) {
            return response()->download($filePath, basename($filePath));
        }

        Log::warning('File fisik sumber daya tidak ditemukan di disk saat diunduh.', [
            'sumber_daya_id' => $id,
            'file_path' => $file_rekognisi->file_path,
            'user_id' => Auth::id(),
        ]);

        return response()->json(['error' => 'File tidak ditemukan.'], 404);
    }

    public function searchSumberDaya(Request $request)
    {
        $keyword = $request->get('keyword');

        $query = SumberDaya::query();
        if ($keyword !== null && trim($keyword) !== '') {
            $query->where('nama_file', 'LIKE', '%' . $keyword . '%');
        }

        return response()->json($query->get());
    }
}
