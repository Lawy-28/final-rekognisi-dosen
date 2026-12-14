<?php

namespace App\Http\Controllers;

use App\Exports\DynamicRekognisiExport;
use App\Models\Dosen;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Services\DynamicCustomFieldFileService;
use App\Services\DynamicFormService;
use App\Services\DynamicRekognisiCollaboratorService;
use App\Services\DynamicRekognisiCommentService;
use App\Services\DynamicRekognisiFileService;
use App\Services\DynamicRekognisiSubmissionService;
use App\Services\DynamicRekognisiWorkflowService;
use App\Services\SecurityAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DynamicRekognisiController extends Controller
{
    public function __construct(
        private readonly DynamicRekognisiSubmissionService $submissionService,
        private readonly DynamicRekognisiWorkflowService $workflowService,
        private readonly DynamicRekognisiCommentService $commentService,
        private readonly DynamicRekognisiCollaboratorService $collaboratorService,
        private readonly DynamicRekognisiFileService $fileService,
        private readonly DynamicCustomFieldFileService $customFieldFileService
    ) {
    }

    /**
     * Resolusi kategori dinamis (is_system = false) termasuk kategori arsip untuk akses historis (M2).
     */
    private function resolveDynamicDefinition(string $slug): FormDefinition
    {
        $definition = FormDefinition::dynamic()
            ->where('slug', $slug)
            ->first();

        if (!$definition) {
            abort(404, 'Kategori rekognisi dinamis tidak ditemukan.');
        }

        return $definition;
    }

    /**
     * Pastikan submission benar-benar milik kategori sesuai slug URL (proteksi IDOR lintas kategori).
     */
    private function resolveScopedSubmission(FormDefinition $definition, int $submissionId): DynamicRekognisiSubmission
    {
        $submission = DynamicRekognisiSubmission::query()
            ->where('form_definition_id', $definition->id)
            ->where('id', $submissionId)
            ->first();

        if (!$submission) {
            abort(404, 'Data pengajuan tidak ditemukan pada kategori ini.');
        }

        return $submission;
    }

    private function ensureOperationalAccess(): \App\Models\User
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessDynamicRekognisi()) {
            abort(403, 'Anda tidak memiliki hak akses untuk fitur rekognisi dinamis ini.');
        }

        return $user;
    }

    /**
     * Halaman daftar submission kategori dinamis (mendukung kategori aktif maupun arsip historis — M2).
     */
    public function index(Request $request, string $slug): View
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);

        $canCreate = $definition->canAcceptNewSubmissions();
        $tableColumns = $this->submissionService->getTableColumns($definition);

        $baseQuery = DynamicRekognisiSubmission::query()
            ->where('form_definition_id', $definition->id);
        $this->submissionService->scopeAccessibleSubmissions($baseQuery, $user);

        // L2: Tentukan ketersediaan filter tahun mengikuti cakupan akses role pengguna
        $hasValidYearSource = $this->submissionService->hasValidYearSource($definition, $baseQuery);

        // Hitung jumlah per status (mengikuti cakupan akses role)
        $statusCountsRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $statusCounts = [
            'Semua' => array_sum($statusCountsRaw),
            'Draft' => (int) ($statusCountsRaw['Draft'] ?? 0),
            'Diajukan' => (int) ($statusCountsRaw['Diajukan'] ?? 0),
            'Ditolak' => (int) ($statusCountsRaw['Ditolak'] ?? 0),
            'Disetujui' => (int) ($statusCountsRaw['Disetujui'] ?? 0),
        ];

        $selectedStatus = trim((string) $request->query('status', 'Semua'));
        if (!in_array($selectedStatus, array_merge(['Semua'], DynamicRekognisiSubmission::VALID_STATUSES), true)) {
            $selectedStatus = 'Semua';
        }

        $searchKeyword = trim((string) $request->query('search', ''));
        $selectedYear = trim((string) $request->query('tahun', ''));

        $listQuery = (clone $baseQuery)->with(['dosen', 'fieldValues.field']);

        if ($selectedStatus !== 'Semua') {
            $listQuery->where('status', $selectedStatus);
        }

        if ($hasValidYearSource && preg_match('/^(20\d{2})$/', $selectedYear)) {
            $listQuery->where('event_year', (int) $selectedYear);
        } else {
            $selectedYear = '';
        }

        if ($searchKeyword !== '') {
            $likeTerm = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $searchKeyword) . '%';
            $listQuery->where(function ($q) use ($likeTerm) {
                $q->where('search_text', 'like', $likeTerm)
                    ->orWhere('nama_dosen', 'like', $likeTerm)
                    ->orWhere('summary_title', 'like', $likeTerm);
            });
        }

        $submissions = $listQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $availableYears = $hasValidYearSource
            ? (clone $baseQuery)
                ->whereNotNull('event_year')
                ->distinct()
                ->orderByDesc('event_year')
                ->pluck('event_year')
                ->all()
            : [];

        $createGroupedFields = $canCreate
            ? $this->submissionService->getGroupedFormFields($definition)
            : collect();
        $canSelectDosen = $canCreate && in_array($user->role, ['admin', 'tendik'], true);
        $dosenList = $canSelectDosen
            ? Dosen::orderBy('nama_lengkap')->get()
            : collect();

        return view('dashboard.dynamic-rekognisi.index', [
            'definition' => $definition,
            'submissions' => $submissions,
            'tableColumns' => $tableColumns,
            'canCreate' => $canCreate,
            'hasValidYearSource' => $hasValidYearSource,
            'availableYears' => $availableYears,
            'statusCounts' => $statusCounts,
            'selectedStatus' => $selectedStatus,
            'searchKeyword' => $searchKeyword,
            'selectedYear' => $selectedYear,
            'submissionService' => $this->submissionService,
            'createGroupedFields' => $createGroupedFields,
            'canSelectDosen' => $canSelectDosen,
            'dosenList' => $dosenList,
        ]);
    }

    /**
     * Tahap 5 (M3): Export Excel generik untuk kategori Dynamic Rekognition.
     * Mengikuti cakupan role, filter aktif (status, tahun, search), anti-IDOR,
     * serta proteksi formula injection tanpa membocorkan path file internal.
     */
    public function export(Request $request, string $slug): BinaryFileResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);

        $baseQuery = DynamicRekognisiSubmission::query()
            ->where('form_definition_id', $definition->id);
        $this->submissionService->scopeAccessibleSubmissions($baseQuery, $user);

        $hasValidYearSource = $this->submissionService->hasValidYearSource($definition, $baseQuery);

        $selectedStatus = trim((string) $request->query('status', 'Semua'));
        if (!in_array($selectedStatus, array_merge(['Semua'], DynamicRekognisiSubmission::VALID_STATUSES), true)) {
            $selectedStatus = 'Semua';
        }

        $searchKeyword = trim((string) $request->query('search', ''));
        $selectedYear = trim((string) $request->query('tahun', ''));

        $exportQuery = clone $baseQuery;

        if ($selectedStatus !== 'Semua') {
            $exportQuery->where('status', $selectedStatus);
        }

        if ($hasValidYearSource && preg_match('/^(20\d{2})$/', $selectedYear)) {
            $exportQuery->where('event_year', (int) $selectedYear);
        }

        if ($searchKeyword !== '') {
            $likeTerm = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $searchKeyword) . '%';
            $exportQuery->where(function ($q) use ($likeTerm) {
                $q->where('search_text', 'like', $likeTerm)
                    ->orWhere('nama_dosen', 'like', $likeTerm)
                    ->orWhere('summary_title', 'like', $likeTerm);
            });
        }

        $safeSlug = Str::slug($definition->slug) ?: 'kategori-dinamis';
        $filename = 'rekognisi-dinamis-' . $safeSlug . '-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(
            new DynamicRekognisiExport($definition, $exportQuery),
            $filename
        );
    }

    /**
     * Halaman form tambah submission dinamis (hanya kategori aktif & tidak arsip).
     */
    public function create(string $slug): View
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);

        if (!$definition->canAcceptNewSubmissions()) {
            abort(403, 'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga tidak dapat menerima pengajuan baru.');
        }

        $groupedFields = $this->submissionService->getGroupedFormFields($definition);
        $canSelectDosen = in_array($user->role, ['admin', 'tendik'], true);
        $dosenList = $canSelectDosen
            ? Dosen::orderBy('nama_lengkap')->get()
            : collect();

        return view('dashboard.dynamic-rekognisi.form', [
            'mode' => 'create',
            'definition' => $definition,
            'submission' => null,
            'groupedFields' => $groupedFields,
            'storedValues' => collect(),
            'storedFieldFiles' => collect(),
            'canSelectDosen' => $canSelectDosen,
            'dosenList' => $dosenList,
        ]);
    }

    /**
     * Simpan submission dinamis baru secara transaksional (M3).
     */
    public function store(Request $request, string $slug): RedirectResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);

        if (!$definition->canAcceptNewSubmissions()) {
            abort(403, 'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga tidak dapat menerima pengajuan baru.');
        }

        // Tolak upaya manipulasi status melalui request
        if ($request->filled('status') && $request->input('status') !== DynamicRekognisiSubmission::STATUS_DRAFT) {
            abort(403, 'Status pengajuan baru tidak dapat dimanipulasi dan selalu dimulai sebagai Draft.');
        }

        // Tentukan pemilik Dosen secara aman berdasarkan role (abaikan dosen_id untuk Dosen & PJ)
        if (in_array($user->role, ['admin', 'tendik'], true)) {
            $request->validate([
                'dosen_id' => ['required', 'integer', 'exists:dosen,id'],
            ], [
                'dosen_id.required' => 'Pemilik dosen wajib dipilih.',
                'dosen_id.exists' => 'Data dosen yang dipilih tidak valid.',
            ]);
            $ownerDosen = Dosen::findOrFail((int) $request->input('dosen_id'));
        } else {
            $ownerDosen = $user->dosen;
            if (!$ownerDosen) {
                throw ValidationException::withMessages([
                    'dosen_id' => 'Profil dosen Anda belum lengkap sehingga belum dapat membuat pengajuan.',
                ]);
            }
        }

        $activeFields = $this->submissionService->getActiveVisibleFields($definition);
        $normalizedValues = $this->submissionService->validateForCreate($request, $definition);
        $preparedFiles = $this->customFieldFileService->validateAllFileFields($request, $activeFields, null, []);

        $submission = DB::transaction(function () use ($definition, $user, $ownerDosen, $normalizedValues, $preparedFiles) {
            $created = $this->submissionService->createSubmission($definition, $user, $ownerDosen, $normalizedValues);
            $this->customFieldFileService->persistPreparedFileFields($definition, $created, $user, $preparedFiles);

            return $created;
        });

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $submission->id])
            ->with('success', 'Pengajuan ' . $definition->name . ' berhasil disimpan sebagai Draft.');
    }

    /**
     * Halaman detail submission berbasis schema_snapshot (M2 & L2).
     */
    public function show(string $slug, int $submission): View
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$this->submissionService->canViewSubmission($user, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat pengajuan ini.');
        }

        $record->load(['dosen', 'creator']);
        $detailData = $this->submissionService->buildDetailStructureFromSnapshot($record);
        $canEdit = $this->submissionService->canEditSubmission($user, $definition, $record);
        $comments = $this->commentService->getRegularComments($record);
        $collaborators = $this->collaboratorService->getCollaborators($record);
        $canAddComment = $this->commentService->canAddComment($user, $definition, $record);
        $canDeleteComment = $this->commentService->canDeleteComment($user, $definition, $record);
        $canManageCollaborators = $this->collaboratorService->canManageCollaborators($user, $definition, $record);
        $canSubmit = $this->workflowService->canSubmit($user, $definition, $record);
        $canVerify = $this->workflowService->canVerify($user, $definition, $record);
        $isResubmit = in_array($record->status, [
            DynamicRekognisiSubmission::STATUS_DITOLAK,
            DynamicRekognisiSubmission::STATUS_DISETUJUI,
        ], true);
        $workflowTimestamps = $record->workflowTimestamps();
        $workflowLogs = $workflowTimestamps['activity_log'];
        $rejectionReasons = $workflowTimestamps['rejection_history'];
        $canViewFiles = $this->fileService->canViewFiles($user, $record);
        $canManageFiles = $this->fileService->canManageFiles($user, $definition, $record);
        $evidenceFiles = $canViewFiles
            ? $this->fileService->getActiveFiles($record)
                ->map(fn ($file) => $this->fileService->formatFileForUi($file))
                ->values()
                ->all()
            : [];

        $availableCollaboratorDosens = collect();
        if ($canManageCollaborators) {
            $excludedDosenIds = $collaborators
                ->pluck('dosen_id')
                ->filter()
                ->push($record->dosen_id)
                ->map(static fn ($id) => (int) $id)
                ->unique()
                ->all();

            $availableCollaboratorDosens = Dosen::query()
                ->whereHas('user')
                ->whereNotIn('id', $excludedDosenIds)
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap']);
        }

        $editGroupedFields = collect();
        $editStoredValues = collect();
        $editStoredFieldFiles = collect();
        $editArchivedValues = collect();
        $editRelaxedRequiredKeys = [];

        if ($canEdit) {
            $editGroupedFields = $this->submissionService->getGroupedFormFields($definition);
            $editStoredValues = DynamicFormService::getValuesForEntity($record);
            $activeCustomFields = $this->submissionService->getActiveVisibleFields($definition);
            $editArchivedValues = DynamicFormService::getArchivedValuesForEntity($record, $activeCustomFields);
            $editRelaxedRequiredKeys = $this->submissionService->getRelaxedRequiredFieldKeysForEdit($definition, $record);
            $editStoredFieldFiles = $this->customFieldFileService
                ->getActiveFilesGroupedByField($record)
                ->map(fn ($group) => $group->map(fn ($f) => $this->customFieldFileService->formatFileForUi($f))->values()->all());
        }

        return view('dashboard.dynamic-rekognisi.show', [
            'definition' => $definition,
            'submission' => $record,
            'detailGroups' => $detailData['groups'],
            'archivedItems' => $detailData['archived_items'],
            'canEdit' => $canEdit,
            'editGroupedFields' => $editGroupedFields,
            'editStoredValues' => $editStoredValues,
            'editStoredFieldFiles' => $editStoredFieldFiles,
            'editArchivedValues' => $editArchivedValues,
            'editRelaxedRequiredKeys' => $editRelaxedRequiredKeys,
            'comments' => $comments,
            'collaborators' => $collaborators,
            'canAddComment' => $canAddComment,
            'canDeleteComment' => $canDeleteComment,
            'canManageCollaborators' => $canManageCollaborators,
            'availableCollaboratorDosens' => $availableCollaboratorDosens,
            'canSubmit' => $canSubmit,
            'canVerify' => $canVerify,
            'isResubmit' => $isResubmit,
            'workflowTimestamps' => $workflowTimestamps,
            'workflowLogs' => $workflowLogs,
            'rejectionReasons' => $rejectionReasons,
            'evidenceFiles' => $evidenceFiles,
            'canViewFiles' => $canViewFiles,
            'canManageFiles' => $canManageFiles,
            'maxEvidenceFiles' => DynamicRekognisiFileService::MAX_FILES_PER_SUBMISSION,
        ]);
    }

    /**
     * Halaman edit submission (terlindung role, kepemilikan, status, dan kategori aktif).
     */
    public function edit(string $slug, int $submission): View
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$this->submissionService->canEditSubmission($user, $definition, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit pengajuan ini.');
        }

        $groupedFields = $this->submissionService->getGroupedFormFields($definition);
        $storedValues = DynamicFormService::getValuesForEntity($record);
        $activeCustomFields = $this->submissionService->getActiveVisibleFields($definition);
        $archivedValues = DynamicFormService::getArchivedValuesForEntity($record, $activeCustomFields);
        $relaxedRequiredKeys = $this->submissionService->getRelaxedRequiredFieldKeysForEdit($definition, $record);

        $storedFieldFiles = $this->customFieldFileService
            ->getActiveFilesGroupedByField($record)
            ->map(fn ($group) => $group->map(fn ($f) => $this->customFieldFileService->formatFileForUi($f))->values()->all());

        return view('dashboard.dynamic-rekognisi.form', [
            'mode' => 'edit',
            'definition' => $definition,
            'submission' => $record,
            'groupedFields' => $groupedFields,
            'storedValues' => $storedValues,
            'storedFieldFiles' => $storedFieldFiles,
            'archivedValues' => $archivedValues,
            'relaxedRequiredKeys' => $relaxedRequiredKeys,
            'canSelectDosen' => false,
            'dosenList' => collect(),
        ]);
    }

    /**
     * Simpan perubahan submission berbasis validasi schema_snapshot (M1 & M3).
     */
    public function update(Request $request, string $slug, int $submission): RedirectResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$this->submissionService->canEditSubmission($user, $definition, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.');
        }

        // Tolak upaya manipulasi status melalui endpoint edit Tahap 4A
        if ($request->filled('status')) {
            abort(403, 'Status pengajuan tidak dapat diubah melalui form edit ini.');
        }

        $activeFields = $this->submissionService->getActiveVisibleFields($definition);
        $relaxedRequiredKeys = $this->submissionService->getRelaxedRequiredFieldKeysForEdit($definition, $record);
        $normalizedValues = $this->submissionService->validateForUpdate($request, $definition, $record);
        $preparedFiles = $this->customFieldFileService->validateAllFileFields($request, $activeFields, $record, $relaxedRequiredKeys);

        DB::transaction(function () use ($record, $definition, $user, $normalizedValues, $preparedFiles) {
            $this->submissionService->updateSubmission($record, $definition, $normalizedValues);
            $this->customFieldFileService->persistPreparedFileFields($definition, $record, $user, $preparedFiles);
        });

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Perubahan pengajuan ' . $definition->name . ' berhasil disimpan.');
    }

    /**
     * Soft-delete submission Dynamic Rekognition secara terotorisasi & anti-IDOR.
     */
    public function destroy(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        $this->submissionService->deleteSubmission($definition, $record, $user, $request);

        $message = 'Pengajuan ' . $definition->name . ' berhasil dihapus.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.index', ['slug' => $definition->slug])
            ->with('success', $message);
    }

    /**
     * Sub-Tahap 4B.2 & 4B.5: Ajukan (Draft -> Diajukan) atau ajukan ulang (Ditolak -> Diajukan).
     */
    public function submit(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        $result = $this->workflowService->submitWithResult($definition, $record, $user, $request);
        $message = $result['is_resubmit']
            ? 'Pengajuan ' . $definition->name . ' berhasil diajukan ulang untuk diverifikasi.'
            : 'Pengajuan ' . $definition->name . ' berhasil diajukan untuk diverifikasi.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status' => $result['submission']->status,
                'is_resubmit' => $result['is_resubmit'],
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', $message);
    }

    /**
     * Sub-Tahap 4B.2 & 4B.5: Setujui pengajuan (Diajukan -> Disetujui).
     */
    public function approve(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        $updated = $this->workflowService->approve($definition, $record, $user, $request);
        $message = 'Pengajuan ' . $definition->name . ' berhasil disetujui.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status' => $updated->status,
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', $message);
    }

    /**
     * Sub-Tahap 4B.2 & 4B.5: Tolak pengajuan (Diajukan -> Ditolak) dengan alasan penolakan wajib.
     */
    public function reject(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        // Pastikan kategori aktif & user berwenang memverifikasi sebelum validasi alasan
        if (!$definition->canAcceptNewSubmissions()) {
            abort(403, 'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga perubahan status tidak diizinkan.');
        }

        if (!$user->canVerifyDosenId($record->dosen_id)) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'penanggung_jawab']);
            abort(403, 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan ini.');
        }

        $alasan = $this->validasiAlasanPenolakan($request);
        $updated = $this->workflowService->reject($definition, $record, $user, $alasan, $request);
        $message = 'Pengajuan ' . $definition->name . ' telah ditolak beserta alasan penolakan.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status' => $updated->status,
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', $message);
    }

    /**
     * Sub-Tahap 4B.3: Tambah komentar biasa pada submission dinamis (hanya verifikator berwenang pada kategori aktif).
     */
    public function storeComment(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$definition->canAcceptNewSubmissions()) {
            abort(403, 'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga perubahan komentar tidak diizinkan.');
        }

        if (!$user->canVerifyDosenId($record->dosen_id)) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'penanggung_jawab']);
            abort(403, 'Anda tidak memiliki kewenangan untuk menambahkan komentar pada pengajuan ini.');
        }

        if ($request->hasAny(['submission_id', 'user_id', 'comment_type', 'is_alasan_penolakan'])) {
            abort(403, 'Atribut internal komentar tidak dapat dimanipulasi.');
        }

        $validated = $request->validate([
            'komentar' => ['required', 'string', 'max:' . DynamicRekognisiCommentService::MAX_COMMENT_LENGTH],
        ], [
            'komentar.required' => 'Komentar wajib diisi.',
            'komentar.string' => 'Komentar harus berupa teks.',
            'komentar.max' => 'Komentar maksimal ' . DynamicRekognisiCommentService::MAX_COMMENT_LENGTH . ' karakter.',
        ]);

        $comment = $this->commentService->addComment($definition, $record, $user, $validated['komentar'], $request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Komentar berhasil ditambahkan.',
                'comment_id' => $comment->id,
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Komentar berhasil ditambahkan.');
    }

    /**
     * Sub-Tahap 4B.3: Hapus komentar biasa milik submission (log workflow & alasan penolakan dilindungi).
     */
    public function destroyComment(Request $request, string $slug, int $submission, int $comment): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        $this->commentService->deleteComment($definition, $record, $comment, $user, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Komentar berhasil dihapus.',
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Komentar berhasil dihapus.');
    }

    /**
     * Sub-Tahap 4B.3: Tambah kolaborator pada submission dinamis (hanya Admin operasional atau pemilik submission).
     */
    public function storeCollaborator(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$definition->canAcceptNewSubmissions()) {
            abort(403, 'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga pengelolaan kolaborator tidak diizinkan.');
        }

        if (!$this->collaboratorService->canManageCollaborators($user, $definition, $record)) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'owner']);
            abort(403, 'Anda tidak memiliki akses untuk menambahkan kolaborator pada pengajuan ini.');
        }

        if ($request->hasAny(['submission_id', 'user_id', 'added_by'])) {
            abort(403, 'Atribut internal kolaborator tidak dapat dimanipulasi.');
        }

        $validated = $request->validate([
            'dosen_id' => ['required', 'integer'],
        ], [
            'dosen_id.required' => 'Dosen kolaborator wajib dipilih.',
            'dosen_id.integer' => 'ID dosen kolaborator tidak valid.',
        ]);

        $collaborator = $this->collaboratorService->addCollaborator(
            $definition,
            $record,
            (int) $validated['dosen_id'],
            $user,
            $request
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kolaborator berhasil ditambahkan.',
                'collaborator_id' => $collaborator->id,
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Kolaborator berhasil ditambahkan.');
    }

    /**
     * Sub-Tahap 4B.3: Hapus kolaborator dari submission dinamis (hanya Admin operasional atau pemilik submission).
     */
    public function destroyCollaborator(Request $request, string $slug, int $submission, int $collaborator): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        $this->collaboratorService->removeCollaborator($definition, $record, $collaborator, $user, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kolaborator berhasil dihapus.',
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Kolaborator berhasil dihapus.');
    }

    /**
     * Sub-Tahap 4B.6: Unggah satu atau beberapa file evidence ke disk privat ('local').
     */
    public function storeFiles(Request $request, string $slug, int $submission): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$this->fileService->canManageFiles($user, $definition, $record)) {
            SecurityAuditService::logAccessDenied($request, $user, ['owner', 'admin', 'tendik']);
            abort(403, 'Anda tidak memiliki hak akses untuk mengunggah bukti pada pengajuan ini.');
        }

        if ($request->hasAny(['disk', 'file_path', 'submission_id', 'uploaded_by', 'form_field_id'])) {
            abort(403, 'Atribut internal berkas bukti tidak dapat dimanipulasi.');
        }

        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $request->validate([
                'files' => ['required', 'array', 'min:1', 'max:' . DynamicRekognisiFileService::MAX_FILES_PER_SUBMISSION],
                'files.*' => self::RULE_FILE_BUKTI_REQUIRED,
                'nama_file' => ['nullable', 'string', 'max:' . DynamicRekognisiFileService::MAX_DISPLAY_NAME_LENGTH],
            ], array_merge($this->pesanValidasiBukti(), [
                'files.required' => 'Minimal satu berkas bukti wajib dipilih.',
                'files.array' => 'Format daftar berkas bukti tidak valid.',
                'files.max' => 'Maksimal ' . DynamicRekognisiFileService::MAX_FILES_PER_SUBMISSION . ' berkas bukti aktif per pengajuan.',
                'files.*.file' => 'Berkas bukti harus berupa file yang valid.',
                'files.*.mimes' => 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.',
                'files.*.mimetypes' => 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.',
                'files.*.max' => 'Ukuran file maksimal 5 MB.',
                'nama_file.max' => 'Nama berkas maksimal ' . DynamicRekognisiFileService::MAX_DISPLAY_NAME_LENGTH . ' karakter.',
            ]));

            $filesInput = $request->file('files');
            $uploadedFiles = is_array($filesInput) ? array_values($filesInput) : [$filesInput];
        } else {
            $request->validate([
                'file' => self::RULE_FILE_BUKTI_REQUIRED,
                'nama_file' => ['nullable', 'string', 'max:' . DynamicRekognisiFileService::MAX_DISPLAY_NAME_LENGTH],
            ], array_merge($this->pesanValidasiBukti(), [
                'file.required' => 'Berkas bukti wajib dipilih.',
                'nama_file.max' => 'Nama berkas maksimal ' . DynamicRekognisiFileService::MAX_DISPLAY_NAME_LENGTH . ' karakter.',
            ]));

            $singleFile = $request->file('file');
            if ($singleFile) {
                $uploadedFiles = [$singleFile];
            }
        }

        $createdFiles = $this->fileService->uploadFiles(
            $definition,
            $record,
            $uploadedFiles,
            $user,
            $request->input('nama_file'),
            $request
        );

        $message = count($createdFiles) > 1
            ? count($createdFiles) . ' berkas bukti berhasil diunggah.'
            : 'Berkas bukti berhasil diunggah.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'files' => array_map(
                    fn ($f) => $this->fileService->formatFileForUi($f->loadMissing(['uploader.dosen', 'uploader.admin'])),
                    $createdFiles
                ),
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', $message);
    }

    /**
     * Sub-Tahap 4B.6: Pratinjau inline berkas bukti (PDF/JPG/PNG) dari disk privat dengan otorisasi penuh.
     */
    public function previewFile(string $slug, int $submission, int $file): StreamedResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$this->fileService->canViewFiles($user, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat berkas bukti pada pengajuan ini.');
        }

        $fileModel = $this->fileService->resolveScopedFile($record, $file);
        $mime = $this->fileService->resolvePreviewableMime($fileModel);
        $this->fileService->assertPhysicalFileExists($fileModel);

        $safeDownloadName = str_replace(['"', "\r", "\n"], '', $fileModel->nama_file);

        return Storage::disk(DynamicRekognisiFileService::STORAGE_DISK)->response(
            $fileModel->file_path,
            $safeDownloadName,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . $safeDownloadName . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    /**
     * Sub-Tahap 4B.6: Unduh berkas bukti dari disk privat dengan otorisasi penuh.
     */
    public function downloadFile(string $slug, int $submission, int $file): StreamedResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        if (!$this->fileService->canViewFiles($user, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh berkas bukti pada pengajuan ini.');
        }

        $fileModel = $this->fileService->resolveScopedFile($record, $file);
        $this->fileService->assertPhysicalFileExists($fileModel);

        $safeDownloadName = str_replace(['"', "\r", "\n"], '', $fileModel->nama_file);

        return Storage::disk(DynamicRekognisiFileService::STORAGE_DISK)->download(
            $fileModel->file_path,
            $safeDownloadName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    /**
     * Sub-Tahap 4B.6: Soft-delete berkas bukti milik submission (file fisik dipertahankan sesuai retensi).
     */
    public function destroyFile(Request $request, string $slug, int $submission, int $file): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);

        $this->fileService->deleteFile($definition, $record, $file, $user, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Berkas bukti berhasil dihapus.',
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Berkas bukti berhasil dihapus.');
    }

    /**
     * Pastikan field benar-benar milik kategori dinamis terkait (proteksi IDOR lintas kategori/field).
     */
    private function resolveScopedField(FormDefinition $definition, int $fieldId): FormField
    {
        $field = FormField::withTrashed()
            ->where('id', $fieldId)
            ->where('form_definition_id', $definition->id)
            ->where('field_type', 'file')
            ->first();

        if (!$field) {
            abort(404, 'Field dokumen tidak ditemukan pada kategori ini.');
        }

        return $field;
    }

    /**
     * Tahap M2 (Opsi A): Pratinjau inline dokumen Custom Field (khusus PDF dan gambar) dengan otorisasi & anti-IDOR.
     */
    public function previewFieldFile(string $slug, int $submission, int $field, int $file): StreamedResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);
        $fieldModel = $this->resolveScopedField($definition, $field);

        if (!$this->customFieldFileService->canViewFiles($user, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen pada pengajuan ini.');
        }

        $fileModel = $this->customFieldFileService->resolveScopedFieldFile($record, $fieldModel->id, $file);
        $mime = $this->customFieldFileService->resolvePreviewableMime($fileModel);
        $this->customFieldFileService->assertPhysicalFileExists($fileModel);

        $safeDownloadName = str_replace(['"', "\r", "\n"], '', $fileModel->nama_file);

        return Storage::disk(DynamicCustomFieldFileService::STORAGE_DISK)->response(
            $fileModel->file_path,
            $safeDownloadName,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . $safeDownloadName . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    /**
     * Tahap M2 (Opsi A): Unduh dokumen Custom Field (attachment untuk seluruh format termasuk Office) dengan otorisasi & anti-IDOR.
     */
    public function downloadFieldFile(string $slug, int $submission, int $field, int $file): StreamedResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);
        $fieldModel = $this->resolveScopedField($definition, $field);

        if (!$this->customFieldFileService->canViewFiles($user, $record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh dokumen pada pengajuan ini.');
        }

        $fileModel = $this->customFieldFileService->resolveScopedFieldFile($record, $fieldModel->id, $file);
        $this->customFieldFileService->assertPhysicalFileExists($fileModel);

        $safeDownloadName = str_replace(['"', "\r", "\n"], '', $fileModel->nama_file);

        return Storage::disk(DynamicCustomFieldFileService::STORAGE_DISK)->download(
            $fileModel->file_path,
            $safeDownloadName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    /**
     * Tahap M2 (Opsi A): Soft-delete dokumen Custom Field secara terotorisasi & anti-IDOR.
     */
    public function destroyFieldFile(Request $request, string $slug, int $submission, int $field, int $file): RedirectResponse|JsonResponse
    {
        $user = $this->ensureOperationalAccess();
        $definition = $this->resolveDynamicDefinition($slug);
        $record = $this->resolveScopedSubmission($definition, $submission);
        $fieldModel = $this->resolveScopedField($definition, $field);

        $this->customFieldFileService->deleteFieldFile($definition, $record, $fieldModel->id, $file, $user, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil dihapus.',
            ], 200);
        }

        return redirect()
            ->route('dynamic-rekognisi.edit', ['slug' => $definition->slug, 'submission' => $record->id])
            ->with('success', 'Dokumen berhasil dihapus.');
    }
}
