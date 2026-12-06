<?php

namespace App\Http\Controllers;

use App\Models\SumberDaya;
use App\Services\FileSizeService;
use Illuminate\Http\Request;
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
            'file' => self::RULE_FILE_BUKTI_REQUIRED,
        ], $this->pesanValidasiBukti());

        $file = $request->file('file');
        $fileSize = $file->getSize();
        $fileName = $request->namaFile . '-' . time() . '.' . $file->getClientOriginalExtension();
        $filePath = 'storage/file/file-rekognisi/' . $fileName;
        if (Storage::exists($filePath)) {
            Storage::delete($filePath);
        }
        $file->move(public_path(path: 'storage/file/file-rekognisi'), $fileName);
        $tipe = 'none';
        if ($file->getClientMimeType() == 'application/pdf') {
            $tipe = 'pdf';
        } else if ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $tipe = 'docx';
        } else if ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
            $tipe = 'xlsx';
        } else if (
            $file->getClientMimeType() == 'image/jpeg' ||
            $file->getClientMimeType() == 'image/png' ||
            $file->getClientMimeType() == 'image/jpg'
        ) {
            $tipe = 'gambar';
        }

        $sumberDaya = SumberDaya::create([
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' =>  $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File rekognisi berhasil diunggah.'], 200);
    }

    function deleteSumberDaya($id)
    {
        $file_rekognisi = SumberDaya::find($id);
        if ($file_rekognisi) {
            $filePath = public_path($file_rekognisi->file_path);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_rekognisi->delete();
            return response()->json(['success' => 'File rekognisi berhasil dihapus.'], 200);
        }
        return response()->json(['error' => 'File tidak ditemukan atau telah dihapus.'], 404);
    }

    public function downloadSumberDaya($id)
    {
        $file_rekognisi = SumberDaya::findOrFail($id);

        $filePath = public_path($file_rekognisi->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function searchSumberDaya(Request $request)
    {
        $keyword = $request->get('keyword');

        $query = SumberDaya::query();
        if ($keyword !== null && trim($keyword) !== '') {
            $query->where('nama_file', 'LIKE', '%' . $keyword . '%');
        }

        $results = $query->get()->map(function (SumberDaya $file) {
            $resolvedBytes = FileSizeService::resolveBytes($file->file_path, $file->size);
            $file->setAttribute('resolved_size', $resolvedBytes);
            $file->setAttribute('formatted_size', FileSizeService::formatBytes($resolvedBytes));
            return $file;
        });

        return response()->json($results);
    }
}
