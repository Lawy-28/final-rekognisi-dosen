<?php

namespace App\Http\Controllers;

use App\Models\SumberDaya;
use App\Services\DocxPreviewService;
use App\Services\FileSizeService;
use App\Services\GuideBookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SumberDayaController extends Controller
{

    public function viewPageSumberDaya()
    {
        $fileSumberDaya = SumberDaya::all();
        $guideBookData = app(GuideBookService::class)->getForUserRole(Auth::user()?->role ?? 'dosen');

        return view('dashboard.sumber-daya.sumber-daya', compact('fileSumberDaya', 'guideBookData'));
    }

    public function uploadSumberDaya(Request $request)
    {
        $formatMsg = 'Format file tidak didukung. Gunakan PDF, DOC, DOCX, JPG, JPEG, PNG, atau WEBP.';
        $sizeMsg = 'Ukuran file maksimal 5 MB.';

        $request->validate([
            'namaFile' => 'required|string|max:255',
            'file' => [
                'required',
                'file',
                'max:5120',
                function (string $attribute, $value, \Closure $fail) use ($formatMsg) {
                    if (!$value instanceof \Illuminate\Http\UploadedFile || !$value->isValid()) {
                        $fail('Berkas harus berupa file yang valid.');
                        return;
                    }

                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    $realPath = $value->getRealPath();
                    if ($realPath === false || !is_file($realPath)) {
                        $fail($formatMsg);
                        return;
                    }

                    $mime = $this->detectMimeType($realPath);
                    if (!$this->isAllowedUploadFile($ext, $mime, $realPath)) {
                        $fail($formatMsg);
                    }
                },
            ],
        ], [
            'namaFile.required' => 'Silakan masukkan nama file.',
            'file.required' => 'Silakan pilih file yang ingin diunggah.',
            'file.file' => 'Berkas harus berupa file yang valid.',
            'file.max' => $sizeMsg,
            'file.uploaded' => $sizeMsg,
        ]);

        $file = $request->file('file');
        $fileSize = $file->getSize();
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $fileName = $request->namaFile . '-' . time() . '.' . $ext;
        $filePath = 'storage/file/file-rekognisi/' . $fileName;
        if (Storage::exists($filePath)) {
            Storage::delete($filePath);
        }
        $file->move(public_path(path: 'storage/file/file-rekognisi'), $fileName);

        $tipe = match ($ext) {
            'pdf' => 'pdf',
            'docx' => 'docx',
            'doc' => 'doc',
            'jpg', 'jpeg', 'png', 'webp' => 'gambar',
            default => 'none',
        };

        $sumberDaya = SumberDaya::create([
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json([
            'success' => 'File "' . $sumberDaya->nama_file . '" berhasil diunggah!',
            'nama_file' => $sumberDaya->nama_file,
        ], 200);
    }

    /**
     * Validasi format upload khusus Sumber Daya berdasarkan ekstensi, MIME nyata (finfo),
     * dan magic bytes untuk mencegah file palsu/spoofed.
     */
    private function isAllowedUploadFile(string $ext, string $mime, string $realPath): bool
    {
        if ($ext === 'pdf') {
            return $mime === 'application/pdf';
        }

        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            return $mime === 'image/jpeg';
        }

        if ($ext === 'png') {
            return $mime === 'image/png';
        }

        if ($ext === 'webp') {
            return $mime === 'image/webp';
        }

        $header = @file_get_contents($realPath, false, null, 0, 8);
        if (!is_string($header) || $header === '') {
            return false;
        }

        if ($ext === 'docx') {
            $allowedDocxMimes = [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream',
            ];
            return in_array($mime, $allowedDocxMimes, true) && str_starts_with($header, "PK\x03\x04");
        }

        if ($ext === 'doc') {
            $allowedDocMimes = [
                'application/msword',
                'application/vnd.ms-office',
                'application/x-ole-storage',
                'application/cdfv2',
                'application/octet-stream',
                'text/rtf',
                'application/rtf',
            ];
            $isOle2 = str_starts_with($header, "\xD0\xCF\x11\xE0");
            $isRtf = str_starts_with($header, '{\rtf');
            return in_array($mime, $allowedDocMimes, true) && ($isOle2 || $isRtf);
        }

        return false;
    }

    function deleteSumberDaya($id)
    {
        $file_rekognisi = SumberDaya::find($id);
        if (!$file_rekognisi) {
            return response()->json(['error' => 'File tidak ditemukan atau telah dihapus.'], 404);
        }

        $deletedName = $file_rekognisi->nama_file;
        $filePath = !empty($file_rekognisi->file_path) ? public_path($file_rekognisi->file_path) : null;

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $file_rekognisi->delete();
            \Illuminate\Support\Facades\DB::commit();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data Sumber Daya: ' . $e->getMessage(), [
                'sumber_daya_id' => $id,
            ]);
            return response()->json(['error' => 'Gagal menghapus file. Silakan coba lagi.'], 500);
        }

        if ($filePath && is_file($filePath)) {
            if (!@unlink($filePath)) {
                \Illuminate\Support\Facades\Log::warning('Metadata Sumber Daya terhapus, namun gagal menghapus file fisik.', [
                    'sumber_daya_id' => $id,
                    'file_path' => $file_rekognisi->file_path,
                ]);
            }
        }

        return response()->json([
            'success' => 'File "' . $deletedName . '" berhasil dihapus!',
            'nama_file' => $deletedName,
        ], 200);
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

    /**
     * Metadata & konten preview aman untuk modal Sumber Daya.
     */
    public function previewSumberDaya($id)
    {
        $file = SumberDaya::find($id);
        if (!$file) {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }

        $realPath = $this->resolveSafeFilePath($file);
        if ($realPath === null) {
            return response()->json(['error' => 'File fisik tidak ditemukan atau tidak dapat diakses.'], 404);
        }

        $ext = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
        $mime = $this->detectMimeType($realPath);
        $formattedSize = FileSizeService::formatForRecord($file->file_path, $file->size);
        $downloadUrl = route('download.sumber.daya', $file->id);
        $inlineUrl = route('preview.sumber.daya.file', $file->id);

        $basePayload = [
            'id' => $file->id,
            'nama_file' => $file->nama_file,
            'ext' => strtoupper($ext ?: 'FILE'),
            'mime' => $mime,
            'formatted_size' => $formattedSize,
            'download_url' => $downloadUrl,
        ];

        // 1. PDF
        if ($ext === 'pdf' && $mime === 'application/pdf') {
            return response()->json(array_merge($basePayload, [
                'mode' => 'pdf',
                'inline_url' => $inlineUrl,
            ]));
        }

        // 2. Gambar raster aman (eksplisit menolak SVG / HTML)
        $safeImageMap = self::safeInlineImageMimeMap();
        if (isset($safeImageMap[$ext]) && in_array($mime, $safeImageMap[$ext], true)) {
            return response()->json(array_merge($basePayload, [
                'mode' => 'image',
                'inline_url' => $inlineUrl,
            ]));
        }

        // 3. DOCX (OpenXML lokal via ZipArchive + DOMDocument, tanpa layanan eksternal)
        $docxMimes = [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ];
        if ($ext === 'docx' && in_array($mime, $docxMimes, true)) {
            $safeHtml = DocxPreviewService::toSafeHtml($realPath);
            if ($safeHtml !== null) {
                return response()->json(array_merge($basePayload, [
                    'mode' => 'docx',
                    'html' => $safeHtml,
                ]));
            }

            return response()->json(array_merge($basePayload, [
                'mode' => 'unsupported',
                'message' => 'Dokumen DOCX ini tidak dapat dirender untuk preview langsung. Silakan unduh file untuk membukanya.',
            ]));
        }

        // 4. DOC lama (binary OLE2 — belum ada parser lokal di project)
        if ($ext === 'doc') {
            return response()->json(array_merge($basePayload, [
                'mode' => 'unsupported',
                'message' => 'Preview langsung belum tersedia untuk format Word lama (.doc). Silakan unduh file untuk membukanya.',
            ]));
        }

        // 5. Format lain (termasuk HTML/SVG/XLSX) -> fallback aman
        return response()->json(array_merge($basePayload, [
            'mode' => 'unsupported',
            'message' => 'Preview langsung belum tersedia untuk format .' . ($ext ?: 'file') . '. Silakan unduh file untuk membukanya.',
        ]));
    }

    /**
     * Stream inline khusus PDF & gambar raster aman (menolak HTML/SVG/script).
     */
    public function streamPreviewSumberDaya($id)
    {
        $file = SumberDaya::find($id);
        if (!$file) {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }

        $realPath = $this->resolveSafeFilePath($file);
        if ($realPath === null) {
            return response()->json(['error' => 'File fisik tidak ditemukan atau tidak dapat diakses.'], 404);
        }

        $ext = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
        $mime = $this->detectMimeType($realPath);

        $isAllowedPdf = ($ext === 'pdf' && $mime === 'application/pdf');
        $safeImageMap = self::safeInlineImageMimeMap();
        $isAllowedImage = isset($safeImageMap[$ext]) && in_array($mime, $safeImageMap[$ext], true);

        if (!$isAllowedPdf && !$isAllowedImage) {
            return response()->json(['error' => 'Format file tidak diizinkan untuk preview inline.'], 415);
        }

        $safeDownloadName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', basename($realPath)) ?: 'preview';

        return response()->file($realPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeDownloadName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Validasi bahwa file fisik benar-benar berada di dalam direktori public_path()
     * (mencegah path traversal meski nilai file_path di DB tidak standar).
     */
    private function resolveSafeFilePath(SumberDaya $file): ?string
    {
        if (empty($file->file_path)) {
            return null;
        }

        $publicBase = realpath(public_path());
        if ($publicBase === false) {
            return null;
        }

        $candidate = public_path(ltrim(str_replace('\\', '/', $file->file_path), '/'));
        $realPath = realpath($candidate);
        if ($realPath === false || !is_file($realPath)) {
            return null;
        }

        $normalizedBase = rtrim(str_replace('\\', '/', $publicBase), '/') . '/';
        $normalizedReal = str_replace('\\', '/', $realPath);
        if (!str_starts_with(strtolower($normalizedReal), strtolower($normalizedBase))) {
            return null;
        }

        return $realPath;
    }

    private function detectMimeType(string $realPath): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $realPath);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return strtolower($detected);
                }
            }
        }

        $fallback = @mime_content_type($realPath);
        return is_string($fallback) ? strtolower($fallback) : 'application/octet-stream';
    }

    /**
     * @return array<string, array<int, string>>
     */
    private static function safeInlineImageMimeMap(): array
    {
        return [
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
            'webp' => ['image/webp'],
            'gif'  => ['image/gif'],
            'bmp'  => ['image/bmp', 'image/x-ms-bmp'],
            'avif' => ['image/avif'],
        ];
    }
}
