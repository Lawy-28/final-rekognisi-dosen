<?php

namespace App\Http\Controllers;

use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\DynamicFormDefinition;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FeedbackReport;
use App\Models\Hki;
use App\Models\Notifikasi;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\Penghargaan;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\User;
use App\Models\VisitingLecture;
use App\Services\DynamicRekognisiSubmissionService;
use App\Services\SecurityAuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class NotifikasiController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Tampilkan halaman daftar & detail notifikasi milik pengguna aktif.
     */
    public function index(Request $request)
    {
        return $this->renderIndex($request, null);
    }

    /**
     * Tampilkan detail notifikasi tertentu (mendukung GET halaman penuh dan AJAX JSON).
     */
    public function show(Request $request, int $id)
    {
        $user = Auth::user();
        $notifikasi = Notifikasi::find($id);

        if (!$notifikasi) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Notifikasi tidak ditemukan.'], 404);
            }
            abort(404);
        }

        if ((int) $notifikasi->user_id !== (int) $user->id) {
            SecurityAuditService::logAccessDenied($request, $user, ['owner']);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Anda tidak memiliki akses untuk membuka notifikasi ini.'], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk membuka notifikasi ini.');
        }

        if ($this->isHiddenInSuperAdminMode($user, $notifikasi)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Notifikasi tidak tersedia pada mode ini.'], 404);
            }
            abort(404);
        }

        if ($notifikasi->status !== 'read') {
            $notifikasi->status = 'read';
            $notifikasi->save();
        }

        if ($request->expectsJson() || $request->ajax()) {
            $enriched = $this->enrichCollection(collect([$notifikasi]))->first();
            $counts = $this->getCounts($user);

            return response()->json([
                'notification' => $this->serializeDetail($user, $enriched),
                'counts' => $counts,
            ], 200);
        }

        return $this->renderIndex($request, $notifikasi);
    }

    /**
     * Tandai satu notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function markAsRead(Request $request, int $id)
    {
        $user = Auth::user();
        $notifikasi = Notifikasi::find($id);

        if (!$notifikasi) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Notifikasi tidak ditemukan.'], 404);
            }
            abort(404);
        }

        if ((int) $notifikasi->user_id !== (int) $user->id) {
            SecurityAuditService::logAccessDenied($request, $user, ['owner']);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Anda tidak memiliki akses untuk mengubah notifikasi ini.'], 403);
            }
            abort(403, 'Anda tidak memiliki akses untuk mengubah notifikasi ini.');
        }

        if ($this->isHiddenInSuperAdminMode($user, $notifikasi)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Notifikasi tidak tersedia pada mode ini.'], 404);
            }
            abort(404);
        }

        if ($notifikasi->status !== 'read') {
            $notifikasi->status = 'read';
            $notifikasi->save();
        }

        $counts = $this->getCounts($user);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Notifikasi ditandai sudah dibaca.',
                'counts' => $counts,
            ], 200);
        }

        return redirect()->to($this->indexRouteFor($user));
    }

    /**
     * Tandai seluruh notifikasi (sesuai cakupan mode aktif) milik pengguna sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();

        $this->scopedQuery($user)
            ->where('status', 'unread')
            ->update(['status' => 'read']);

        $counts = $this->getCounts($user);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Semua notifikasi telah ditandai sudah dibaca.',
                'counts' => $counts,
            ], 200);
        }

        return redirect()->to($this->indexRouteFor($user));
    }

    private function renderIndex(Request $request, ?Notifikasi $selectedNotifikasi)
    {
        $user = Auth::user();
        $filter = strtolower(trim((string) $request->query('filter', 'all')));
        if (!in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }

        // Dukung juga query ?selected={id} dengan validasi kepemilikan ketat
        if (!$selectedNotifikasi && $request->filled('selected') && ctype_digit((string) $request->query('selected'))) {
            $candidate = Notifikasi::find((int) $request->query('selected'));
            if ($candidate) {
                if ((int) $candidate->user_id !== (int) $user->id) {
                    SecurityAuditService::logAccessDenied($request, $user, ['owner']);
                    abort(403, 'Anda tidak memiliki akses untuk membuka notifikasi ini.');
                }
                if (!$this->isHiddenInSuperAdminMode($user, $candidate)) {
                    if ($candidate->status !== 'read') {
                        $candidate->status = 'read';
                        $candidate->save();
                    }
                    $selectedNotifikasi = $candidate;
                }
            }
        }

        $counts = $this->getCounts($user);

        $query = $this->scopedQuery($user)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filter === 'unread') {
            $query->where('status', 'unread');
        } elseif ($filter === 'read') {
            $query->where('status', 'read');
        }

        $notifications = $query->paginate(self::PER_PAGE)->withQueryString();
        $this->enrichCollection($notifications->getCollection());

        $selectedDetail = null;
        if ($selectedNotifikasi) {
            $enrichedSelected = $this->enrichCollection(collect([$selectedNotifikasi]))->first();
            $selectedDetail = $this->serializeDetail($user, $enrichedSelected);
        }

        $isSuperAdminMode = $user->isInSuperAdminMode();
        $routePrefix = $isSuperAdminMode ? 'super-admin.notifikasi' : 'notifikasi';
        $backUrl = $this->resolveBackUrl($request, $user);

        return view('notifikasi.index', [
            'notifications' => $notifications,
            'selectedDetail' => $selectedDetail,
            'activeFilter' => $filter,
            'counts' => $counts,
            'isSuperAdminMode' => $isSuperAdminMode,
            'routePrefix' => $routePrefix,
            'backUrl' => $backUrl,
        ]);
    }

    /**
     * Tentukan URL halaman asal secara aman dan simpan di session per mode
     * agar tetap diingat saat pengguna mengganti filter, pagination, atau membuka detail.
     */
    private function resolveBackUrl(Request $request, User $user): string
    {
        $isSuperAdminMode = $user->isInSuperAdminMode();
        $sessionKey = $isSuperAdminMode
            ? 'notifikasi_back_url_super_admin'
            : 'notifikasi_back_url_operational';
        $fallbackUrl = $isSuperAdminMode
            ? route('super-admin.dashboard')
            : route('home');

        $referer = $request->headers->get('referer');
        $safeReferer = $this->sanitizeInternalBackUrl($referer, $request, $user);
        if ($safeReferer !== null) {
            $request->session()->put($sessionKey, $safeReferer);
            return $safeReferer;
        }

        $stored = $request->session()->get($sessionKey);
        if (is_string($stored)) {
            $safeStored = $this->sanitizeInternalBackUrl($stored, $request, $user);
            if ($safeStored !== null) {
                return $safeStored;
            }
            $request->session()->forget($sessionKey);
        }

        return $fallbackUrl;
    }

    /**
     * Validasi URL internal yang aman untuk tombol Kembali:
     * - Harus berasal dari host aplikasi yang sama (mencegah open redirect).
     * - Tidak mengarah kembali ke halaman notifikasi / auth / switch-mode (mencegah loop).
     * - Sesuai mode akses aktif (Admin/Operasional vs Super Admin).
     * - Rute GET harus terdaftar dan sesuai role pengguna.
     */
    private function sanitizeInternalBackUrl(?string $candidate, Request $request, User $user): ?string
    {
        $candidate = trim((string) ($candidate ?? ''));
        if ($candidate === '' || str_contains($candidate, "\r") || str_contains($candidate, "\n")) {
            return null;
        }

        // Tolak protocol-relative URL (//evil.com)
        if (str_starts_with($candidate, '//')) {
            return null;
        }

        $parsed = parse_url($candidate);
        if ($parsed === false) {
            return null;
        }

        if (isset($parsed['scheme']) && !in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return null;
        }

        if (isset($parsed['host'])) {
            if (strtolower($parsed['host']) !== strtolower($request->getHost())) {
                return null;
            }
            if (isset($parsed['port']) && (int) $parsed['port'] !== (int) $request->getPort()) {
                return null;
            }
        }

        $path = '/' . ltrim((string) ($parsed['path'] ?? '/'), '/');
        if (str_contains($path, '..')) {
            return null;
        }

        $normalizedPath = rtrim($path, '/') ?: '/';

        // Cegah loop ke halaman notifikasi sendiri atau rute non-halaman
        $blockedExact = ['/', '/notifikasi', '/super-admin/notifikasi', '/login', '/logout', '/account/switch-mode', '/session-status', '/up'];
        if (
            in_array($normalizedPath, $blockedExact, true)
            || str_starts_with($normalizedPath, '/notifikasi/')
            || str_starts_with($normalizedPath, '/super-admin/notifikasi/')
        ) {
            return null;
        }

        // Isolasi mode akses: Super Admin hanya kembali ke halaman Super Admin; Operasional tidak boleh ke Super Admin
        $isSuperAdminPath = $normalizedPath === '/super-admin' || str_starts_with($normalizedPath, '/super-admin/');
        if ($user->isInSuperAdminMode() && !$isSuperAdminPath) {
            return null;
        }
        if (!$user->isInSuperAdminMode() && $isSuperAdminPath) {
            return null;
        }

        // Pastikan rute GET benar-benar terdaftar dan sesuai middleware role/mode
        try {
            $matchedRoute = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (HttpExceptionInterface $e) {
            return null;
        } catch (\Throwable $e) {
            return null;
        }

        foreach ($matchedRoute->gatherMiddleware() as $middleware) {
            if (!is_string($middleware)) {
                continue;
            }
            if (str_starts_with($middleware, 'role:')) {
                $allowedRoles = array_map('trim', explode(',', substr($middleware, 5)));
                if (!in_array($user->role, $allowedRoles, true)) {
                    return null;
                }
            }
            if ($middleware === 'mode:super_admin' && !$user->isInSuperAdminMode()) {
                return null;
            }
        }

        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
        return $path . $query;
    }

    private function scopedQuery(User $user): Builder
    {
        $query = Notifikasi::where('user_id', $user->id);

        // Selaras dengan AppServiceProvider: dalam mode Super Admin, sembunyikan notifikasi Laporan & Saran tanpa mengubah/menghapusnya
        if ($user->isInSuperAdminMode()) {
            $query->where(function ($q) {
                $q->whereNull('url')
                    ->orWhere('url', 'not like', 'laporan-saran%');
            });
        }

        return $query;
    }

    private function isHiddenInSuperAdminMode(User $user, Notifikasi $notifikasi): bool
    {
        if (!$user->isInSuperAdminMode()) {
            return false;
        }

        $normalized = ltrim(trim((string) ($notifikasi->url ?? '')), '/');
        return str_starts_with($normalized, 'laporan-saran');
    }

    private function getCounts(User $user): array
    {
        $total = $this->scopedQuery($user)->count();
        $unread = $this->scopedQuery($user)->where('status', 'unread')->count();

        return [
            'total' => $total,
            'unread' => $unread,
            'read' => max(0, $total - $unread),
        ];
    }

    private function indexRouteFor(User $user): string
    {
        return $user->isInSuperAdminMode()
            ? route('super-admin.notifikasi.index')
            : route('notifikasi.index');
    }

    /**
     * Memperkaya koleksi notifikasi dengan nama lengkap, avatar/inisial, badge role, dan klasifikasi jenis.
     */
    private function enrichCollection(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $dosenList = Dosen::select(['id', 'user_id', 'nama_lengkap', 'foto_profile'])
            ->with('user:id,role')
            ->get();

        $dosenByNama = [];
        $appointedTendik = null;
        $appointedPj = null;

        foreach ($dosenList as $d) {
            $role = $d->user?->role;
            $key = mb_strtolower(trim((string) $d->nama_lengkap));
            if ($key !== '') {
                $dosenByNama[$key] = [
                    'nama_lengkap' => $d->nama_lengkap,
                    'foto_profile' => $d->foto_profile,
                    'role' => $role,
                ];
            }
            if ($role === 'tendik' && !$appointedTendik) {
                $appointedTendik = $d;
            }
            if ($role === 'penanggung_jawab' && !$appointedPj) {
                $appointedPj = $d;
            }
        }

        foreach ($items as $item) {
            $rawName = trim((string) ($item->nama_pengirim ?? ''));
            $lowerName = mb_strtolower($rawName);
            $isSystem = $rawName === ''
                || in_array($lowerName, ['sistem', 'system', 'sistem rekognisi dosen', 'notifikasi sistem'], true);

            $displayName = $isSystem ? 'Sistem Rekognisi Dosen' : $rawName;
            $roleBadge = null;
            $roleType = null;

            if (!$isSystem) {
                if (isset($dosenByNama[$lowerName])) {
                    $matched = $dosenByNama[$lowerName];
                    $displayName = $matched['nama_lengkap'];
                    if ($matched['role'] === 'tendik') {
                        $roleBadge = 'Tendik';
                        $roleType = 'tendik';
                    } elseif ($matched['role'] === 'penanggung_jawab') {
                        $roleBadge = 'Penanggung Jawab';
                        $roleType = 'penanggung_jawab';
                    }
                    if (empty($item->profile_pengirim) && !empty($matched['foto_profile'])) {
                        $item->profile_pengirim = $matched['foto_profile'];
                    }
                } elseif (in_array($lowerName, ['tenaga kependidikan', 'tendik'], true)) {
                    if ($appointedTendik) {
                        $displayName = $appointedTendik->nama_lengkap;
                        $roleBadge = 'Tendik';
                        $roleType = 'tendik';
                        if (empty($item->profile_pengirim) && !empty($appointedTendik->foto_profile)) {
                            $item->profile_pengirim = $appointedTendik->foto_profile;
                        }
                    } else {
                        $displayName = 'Tenaga Kependidikan';
                    }
                } elseif ($lowerName === 'penanggung jawab') {
                    if ($appointedPj) {
                        $displayName = $appointedPj->nama_lengkap;
                        $roleBadge = 'Penanggung Jawab';
                        $roleType = 'penanggung_jawab';
                        if (empty($item->profile_pengirim) && !empty($appointedPj->foto_profile)) {
                            $item->profile_pengirim = $appointedPj->foto_profile;
                        }
                    } else {
                        $displayName = 'Penanggung Jawab';
                    }
                } elseif (preg_match('/^admin(\s+yarsi|\s+fti)?$/i', $rawName)) {
                    $roleBadge = 'Admin';
                    $roleType = 'admin';
                }
            }

            $hasPhoto = !$isSystem
                && !empty($item->profile_pengirim)
                && file_exists(public_path($item->profile_pengirim));

            [$typeKey, $typeLabel] = $this->classifyNotification($item);

            $item->sender_display_name = $displayName;
            $item->sender_role_badge = $roleBadge;
            $item->sender_role_type = $roleType;
            $item->is_system_sender = $isSystem;
            $item->has_sender_photo = $hasPhoto;
            $item->sender_photo_url = $hasPhoto ? asset($item->profile_pengirim) : null;
            $item->sender_initials = User::initialsFromName($displayName);
            $item->type_key = $typeKey;
            $item->type_label = $typeLabel;
        }

        return $items;
    }

    /**
     * Klasifikasikan judul/jenis notifikasi berdasarkan pesan & URL yang tersimpan.
     */
    private function classifyNotification(Notifikasi $item): array
    {
        $msg = mb_strtolower((string) ($item->komentar ?? ''));
        $url = ltrim(mb_strtolower((string) ($item->url ?? '')), '/');

        if (str_starts_with($url, 'laporan-saran') || str_contains($msg, 'laporan & saran')) {
            return ['feedback', 'Laporan & Saran'];
        }
        if (str_contains($msg, 'diundang sebagai kolaborator')) {
            return ['collaboration', 'Undangan Kolaborasi'];
        }
        if (str_contains($msg, 'kolaborator') || str_contains($msg, 'mengklaim')) {
            return ['collaboration', 'Pembaruan Kolaborasi'];
        }
        if (str_contains($msg, 'telah disetujui')) {
            return ['approved', 'Pengajuan Disetujui'];
        }
        if (str_contains($msg, 'telah ditolak')) {
            return ['rejected', 'Pengajuan Ditolak'];
        }
        if (str_contains($msg, 'komentar baru') || str_contains($msg, 'mendapatkan komentar')) {
            return ['comment', 'Komentar Baru'];
        }
        if (str_contains($msg, 'telah diajukan') || str_contains($msg, 'pengajuan baru')) {
            return ['submitted', 'Pengajuan Baru'];
        }

        return ['general', 'Notifikasi Sistem'];
    }

    private function serializeDetail(User $user, Notifikasi $item): array
    {
        $createdAt = $item->created_at ? Carbon::parse($item->created_at) : null;
        $target = $this->resolveTarget($user, $item);

        return [
            'id' => (int) $item->id,
            'sender_display_name' => $item->sender_display_name ?? $item->nama_pengirim ?? 'Pengguna',
            'sender_role_badge' => $item->sender_role_badge ?? null,
            'sender_role_type' => $item->sender_role_type ?? null,
            'is_system_sender' => (bool) ($item->is_system_sender ?? false),
            'has_sender_photo' => (bool) ($item->has_sender_photo ?? false),
            'sender_photo_url' => $item->sender_photo_url ?? null,
            'sender_initials' => $item->sender_initials ?? User::initialsFromName($item->nama_pengirim ?? 'Pengguna'),
            'type_key' => $item->type_key ?? 'general',
            'type_label' => $item->type_label ?? 'Notifikasi Sistem',
            'komentar' => (string) ($item->komentar ?? ''),
            'status' => (string) ($item->status ?? 'read'),
            'date_short' => $createdAt ? $createdAt->format('d-m-Y') : '-',
            'time_short' => $createdAt ? $createdAt->format('H:i') : '-',
            'date_full' => $createdAt ? $createdAt->locale('id')->translatedFormat('l, d F Y • H:i') : '-',
            'target' => $target,
        ];
    }

    /**
     * Validasi keberadaan tujuan rekognisi dan hak akses pengguna saat ini secara aman.
     */
    private function resolveTarget(User $user, Notifikasi $item): array
    {
        $rawUrl = trim((string) ($item->url ?? ''));
        if ($rawUrl === '') {
            return [
                'has_target' => false,
                'can_open' => false,
                'url' => null,
                'button_label' => 'Lihat Detail Rekognisi',
                'unavailable_reason' => null,
            ];
        }

        // Cegah open redirect / skema eksternal
        if (preg_match('#^(https?:)?//#i', $rawUrl) || str_contains($rawUrl, '..')) {
            return [
                'has_target' => true,
                'can_open' => false,
                'url' => null,
                'button_label' => 'Lihat Detail Rekognisi',
                'unavailable_reason' => 'Tautan tujuan tidak valid.',
            ];
        }

        $path = ltrim($rawUrl, '/');
        $cleanPath = explode('?', $path, 2)[0];

        // Dalam Mode Super Admin, halaman operasional rekognisi diisolasi oleh EnforceSuperAdminIsolationMiddleware
        if ($user->isInSuperAdminMode() && !str_starts_with($cleanPath, 'super-admin')) {
            return [
                'has_target' => true,
                'can_open' => false,
                'url' => null,
                'button_label' => 'Lihat Detail Rekognisi',
                'unavailable_reason' => 'Detail rekognisi hanya dapat dibuka pada Mode Admin. Beralih ke Mode Admin melalui menu profil untuk melihat detail rekognisi terkait.',
            ];
        }

        // 1. Laporan & Saran (khusus Admin operasional)
        if (preg_match('#^laporan-saran/(\d+)$#', $cleanPath, $m)) {
            $report = FeedbackReport::find((int) $m[1]);
            $canOpen = $report !== null && $user->role === 'admin' && !$user->isInSuperAdminMode();
            return [
                'has_target' => true,
                'can_open' => $canOpen,
                'url' => $canOpen ? '/' . $path : null,
                'button_label' => 'Lihat Detail Laporan & Saran',
                'unavailable_reason' => $canOpen ? null : 'Data laporan terkait sudah tidak tersedia atau Anda tidak memiliki hak akses.',
            ];
        }

        // 2. Kategori Rekognisi Dinamis
        if (preg_match('#^rekognisi-dinamis/([a-zA-Z0-9\-_]+)/(\d+)$#', $cleanPath, $m)) {
            $def = DynamicFormDefinition::where('slug', $m[1])->first();
            $sub = $def ? DynamicRekognisiSubmission::where('id', (int) $m[2])
                ->where('form_definition_id', $def->id)
                ->first() : null;

            $canOpen = false;
            if ($def && $sub) {
                $canOpen = app(DynamicRekognisiSubmissionService::class)->canViewSubmission($user, $def, $sub);
            }

            return [
                'has_target' => true,
                'can_open' => $canOpen,
                'url' => $canOpen ? '/' . $path : null,
                'button_label' => 'Lihat Detail Rekognisi',
                'unavailable_reason' => $canOpen ? null : 'Data rekognisi terkait sudah tidak tersedia atau Anda tidak memiliki hak akses.',
            ];
        }

        // 3. Sepuluh Jenis Rekognisi Bawaan
        $legacyModules = [
            'detail-rekognisi' => [Rekognisi::class, 'kolaborator_rekognisi', 'rekognisi_id'],
            'detail-publikasi' => [Publikasi::class, 'kolaborator_publikasi', 'publikasi_id'],
            'detail-hki' => [Hki::class, 'kolaborator_hki', 'hki_id'],
            'detail-penelitian' => [Penelitian::class, 'kolaborator_penelitian', 'penelitian_id'],
            'detail-pengabdian' => [Pengabdian::class, 'kolaborator_pengabdian', 'pengabdian_id'],
            'detail-visiting-lecture' => [VisitingLecture::class, 'kolaborator_visiting_lectures', 'visiting_lecture_id'],
            'detail-penghargaan' => [Penghargaan::class, 'kolaborator_penghargaans', 'penghargaan_id'],
            'detail-sertifikasi' => [Sertifikasi::class, 'kolaborator_sertifikasis', 'sertifikasi_id'],
            'detail-anggota-profesi' => [AnggotaProfesi::class, 'kolaborator_anggota_profesis', 'anggota_profesi_id'],
            'detail-rekognisi-lainnya' => [RekognisiLainnya::class, 'kolaborator_rekognisi_lainnyas', 'rekognisi_lainnya_id'],
            'rekognisi-lainnya' => [RekognisiLainnya::class, 'kolaborator_rekognisi_lainnyas', 'rekognisi_lainnya_id'],
        ];

        foreach ($legacyModules as $prefix => [$modelClass, $collabTable, $fkCol]) {
            if (preg_match('#^' . preg_quote($prefix, '#') . '/(\d+)$#', $cleanPath, $m)) {
                $record = $modelClass::find((int) $m[1]);
                $canOpen = $record !== null && $this->canAccessLegacyRecord($user, (int) $record->dosen_id, $collabTable, $fkCol, (int) $record->id);

                return [
                    'has_target' => true,
                    'can_open' => $canOpen,
                    'url' => $canOpen ? '/' . $path : null,
                    'button_label' => 'Lihat Detail Rekognisi',
                    'unavailable_reason' => $canOpen ? null : 'Data rekognisi terkait sudah tidak tersedia atau Anda tidak memiliki hak akses.',
                ];
            }
        }

        return [
            'has_target' => true,
            'can_open' => false,
            'url' => null,
            'button_label' => 'Lihat Detail Rekognisi',
            'unavailable_reason' => 'Data tujuan notifikasi tidak ditemukan atau sudah tidak tersedia.',
        ];
    }

    private function canAccessLegacyRecord(User $user, int $ownerDosenId, string $collabTable, string $fkCol, int $recordId): bool
    {
        if (in_array($user->role, ['admin', 'tendik'], true)) {
            return true;
        }

        $userDosenId = (int) ($user->dosen?->id ?? 0);
        if ($userDosenId > 0 && $userDosenId === $ownerDosenId) {
            return true;
        }

        if ($user->role === 'penanggung_jawab') {
            $accessible = $user->accessibleDosenIds();
            if (in_array($ownerDosenId, $accessible, true)) {
                return true;
            }
        }

        if ($userDosenId > 0) {
            return DB::table($collabTable)
                ->where($fkCol, $recordId)
                ->where('dosen_id', $userDosenId)
                ->exists();
        }

        return false;
    }
}
