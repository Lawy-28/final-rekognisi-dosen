<?php

namespace App\Http\Controllers;

use App\Models\FeedbackReport;
use App\Models\FeedbackReportPhoto;
use App\Services\FeedbackReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeedbackReportController extends Controller
{
    public function __construct(
        private readonly FeedbackReportService $feedbackReportService
    ) {
    }

    /**
     * Simpan laporan bug atau saran dari 4 role operasional (Dosen, Admin FTI, PJ, Tendik).
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! FeedbackReportService::canSubmit($user)) {
            abort(403, 'Anda tidak memiliki izin untuk mengirim laporan atau saran.');
        }

        // Tangani error upload level PHP (mis. UPLOAD_ERR_INI_SIZE saat upload_max_filesize server < 5 MB)
        // sebelum Laravel mengembalikan pesan teknis mentah "The photos.X failed to upload."
        $rawPhotos = $request->file('photos', []);
        if (! is_array($rawPhotos)) {
            $rawPhotos = $rawPhotos ? [$rawPhotos] : [];
        }

        foreach ($rawPhotos as $idx => $uploadedFile) {
            if ($uploadedFile instanceof \Illuminate\Http\UploadedFile && ! $uploadedFile->isValid()) {
                $photoNumber = is_numeric($idx) ? ((int) $idx + 1) : 1;
                $errorCode = $uploadedFile->getError();
                $serverMaxFile = ini_get('upload_max_filesize') ?: '2M';

                $friendlyMessage = match ($errorCode) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Foto ke-{$photoNumber} melebihi batas ukuran unggah server ({$serverMaxFile}). Gunakan foto berukuran lebih kecil atau minta administrator meningkatkan batas upload server.",
                    UPLOAD_ERR_PARTIAL => "Unggahan foto ke-{$photoNumber} terputus sebelum selesai. Silakan coba kirim ulang.",
                    default => "Foto ke-{$photoNumber} gagal diunggah ke server. Pastikan ukuran maksimal 5 MB dan format PNG, JPG, JPEG, atau WEBP.",
                };

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'photos.' . $idx => $friendlyMessage,
                ]);
            }
        }

        $request->validate([
            'description' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = FeedbackReportService::normalizeLineEndings((string) $value);
                    if (trim($normalized) === '') {
                        $fail('Silakan tulis deskripsi masalah atau saran terlebih dahulu.');

                        return;
                    }
                    $charCount = FeedbackReportService::countCharacters($normalized);
                    if ($charCount > FeedbackReportService::MAX_CHARACTERS) {
                        $fail('Deskripsi melebihi batas maksimal ' . FeedbackReportService::MAX_CHARACTERS . ' karakter (saat ini ' . $charCount . ' karakter).');
                    }
                },
            ],
            'photos' => ['nullable', 'array', 'max:' . FeedbackReportService::MAX_PHOTOS],
            'photos.*' => ['file'],
            'page_url' => ['nullable', 'string', 'max:500'],
        ], [
            'description.required' => 'Silakan tulis deskripsi masalah atau saran terlebih dahulu.',
            'photos.max' => 'Maksimal ' . FeedbackReportService::MAX_PHOTOS . ' foto dalam satu laporan.',
            'photos.*.uploaded' => 'Salah satu foto gagal diunggah ke server. Pastikan ukuran setiap foto maksimal 5 MB dan tidak melebihi batas unggah server.',
            'photos.*.file' => 'Berkas foto yang diunggah tidak valid.',
        ]);

        $uploadedPhotos = $rawPhotos;

        $report = $this->feedbackReportService->createReport(
            $user,
            (string) $request->input('description', ''),
            $uploadedPhotos,
            $request->input('page_url')
        );

        return response()->json([
            'message' => 'Terima kasih! Laporan & saran Anda berhasil dikirim.',
            'report_id' => $report->id,
            'photos_count' => $report->photos->count(),
            'char_count' => FeedbackReportService::countCharacters($report->description),
        ], 201);
    }

    /**
     * Halaman daftar Laporan & Saran (HANYA Admin FTI mode operasional).
     */
    public function index(Request $request)
    {
        if (! FeedbackReportService::canManageReports(Auth::user())) {
            abort(403, 'Hanya Admin FTI yang dapat mengakses halaman Laporan & Saran.');
        }

        $reports = FeedbackReport::query()
            ->withCount('photos')
            ->latest('created_at')
            ->latest('id')
            ->paginate(12);

        return view('dashboard.laporan-saran.index', [
            'reports' => $reports,
        ]);
    }

    /**
     * Detail lengkap laporan beserta daftar URL foto terproteksi (HANYA Admin FTI mode operasional).
     */
    public function show(Request $request, FeedbackReport $report)
    {
        if (! FeedbackReportService::canManageReports(Auth::user())) {
            abort(403, 'Hanya Admin FTI yang dapat melihat detail Laporan & Saran.');
        }

        $report->load('photos');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'id' => $report->id,
                'reporter_name' => $report->reporter_name,
                'reporter_role' => $report->reporter_role,
                'reporter_role_label' => $report->reporterRoleLabel(),
                'description' => $report->description,
                'char_count' => FeedbackReportService::countCharacters($report->description),
                'page_url' => $report->page_url,
                'created_at_formatted' => $report->created_at?->format('d M Y, H:i') ?? '-',
                'photos' => $report->photos->map(fn (FeedbackReportPhoto $photo): array => [
                    'id' => $photo->id,
                    'original_name' => $photo->original_name,
                    'size_formatted' => $photo->formattedSize(),
                    'preview_url' => route('feedback-reports.photo.preview', [
                        'report' => $report->id,
                        'photo' => $photo->id,
                    ]),
                ])->values()->all(),
            ]);
        }

        return view('dashboard.laporan-saran.show', [
            'report' => $report,
        ]);
    }

    /**
     * Hapus laporan secara permanen beserta seluruh foto dan notifikasi terkait (HANYA Admin FTI operasional).
     */
    public function destroy(Request $request, FeedbackReport $report)
    {
        if (! FeedbackReportService::canManageReports(Auth::user())) {
            abort(403, 'Hanya Admin FTI yang dapat menghapus Laporan & Saran.');
        }

        try {
            $this->feedbackReportService->deleteReport($report);
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Gagal menghapus laporan. Silakan coba lagi.',
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal menghapus laporan. Silakan coba lagi.');
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Laporan & saran beserta seluruh foto terkait berhasil dihapus permanen.',
            ], 200);
        }

        return redirect()
            ->route('feedback-reports.index')
            ->with('success', 'Laporan & saran beserta seluruh foto terkait berhasil dihapus permanen.');
    }

    /**
     * Streaming inline foto bukti dari private storage (HANYA Admin FTI + anti-IDOR).
     */
    public function previewPhoto(FeedbackReport $report, FeedbackReportPhoto $photo): StreamedResponse
    {
        if (! FeedbackReportService::canManageReports(Auth::user())) {
            abort(403, 'Hanya Admin FTI yang dapat melihat foto Laporan & Saran.');
        }

        if ((int) $photo->feedback_report_id !== (int) $report->id) {
            abort(404, 'Foto tidak ditemukan pada laporan ini.');
        }

        if (! FeedbackReportService::isSafeStoredPhotoLocation($photo->disk, $photo->file_path)) {
            abort(404, 'Berkas foto tidak valid.');
        }

        if (! Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($photo->file_path)) {
            abort(404, 'Berkas foto tidak ditemukan.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', (string) $photo->original_name);

        return Storage::disk(FeedbackReportService::PRIVATE_DISK)->response($photo->file_path, $safeName, [
            'Content-Type' => $photo->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
