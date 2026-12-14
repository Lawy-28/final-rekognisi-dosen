<?php

namespace App\Services;

use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DynamicRekognisiWorkflowService
{
    public function __construct(
        private readonly DynamicRekognisiSubmissionService $submissionService
    ) {
    }

    /**
     * Periksa apakah pengguna berwenang mengajukan / mengajukan ulang submission saat ini.
     * Mengikuti pola Legacy (`detail-rekognisi.blade.php:646` & `RekognisiController.php:578-621`):
     * - Draft -> Diajukan: Admin FTI, Tendik, pemilik (Dosen / PJ sendiri).
     * - Ditolak / Disetujui -> Diajukan (ajukan ulang): Admin FTI, pemilik (Dosen / PJ sendiri).
     *   Tendik TIDAK boleh mengajukan ulang selain dari Draft.
     * - Diajukan: tidak dapat diajukan kembali.
     */
    public function canSubmit(User $user, FormDefinition $definition, DynamicRekognisiSubmission $submission): bool
    {
        if (!$user->canAccessDynamicRekognisi() || !$definition->canAcceptNewSubmissions()) {
            return false;
        }

        if ($submission->status === DynamicRekognisiSubmission::STATUS_DRAFT) {
            if (in_array($user->role, ['admin', 'tendik'], true)) {
                return true;
            }

            return $this->isSubmissionOwner($user, $submission);
        }

        if (in_array($submission->status, [
            DynamicRekognisiSubmission::STATUS_DITOLAK,
            DynamicRekognisiSubmission::STATUS_DISETUJUI,
        ], true)) {
            if ($user->role === 'admin') {
                return true;
            }

            if ($user->role === 'tendik') {
                return false;
            }

            return $this->isSubmissionOwner($user, $submission);
        }

        return false;
    }

    /**
     * Periksa apakah pengguna berwenang menyetujui atau menolak submission saat ini.
     * Mengikuti pola Legacy (`detail-rekognisi.blade.php:653`):
     * Admin FTI operasional atau Penanggung Jawab yang lolos canVerifyDosenId(),
     * pada seluruh status non-Draft (Diajukan, Ditolak, Disetujui).
     */
    public function canVerify(User $user, FormDefinition $definition, DynamicRekognisiSubmission $submission): bool
    {
        if (!$user->canAccessDynamicRekognisi() || !$definition->canAcceptNewSubmissions()) {
            return false;
        }

        if ($submission->status === DynamicRekognisiSubmission::STATUS_DRAFT) {
            return false;
        }

        return $user->canVerifyDosenId($submission->dosen_id);
    }

    /**
     * Ajukan (Draft -> Diajukan) atau ajukan ulang (Ditolak -> Diajukan) secara transaksional.
     * Mempertahankan return DynamicRekognisiSubmission untuk kompatibilitas pemanggil.
     */
    public function submit(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        ?Request $request = null
    ): DynamicRekognisiSubmission {
        return $this->submitWithResult($definition, $submission, $actor, $request)['submission'];
    }

    /**
     * Jalankan submit/resubmit secara transaksional dan kembalikan metadata hasil aktual transaksi (L2).
     *
     * @return array{submission: DynamicRekognisiSubmission, is_resubmit: bool}
     */
    public function submitWithResult(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        ?Request $request = null
    ): array {
        $this->ensureActiveCategory($definition);
        $this->ensureActorCanSubmitRoleAndOwnership($actor, $submission, $request);

        $transitionMeta = DB::transaction(function () use ($definition, $submission, $actor) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actor->role === 'tendik' && $locked->status !== DynamicRekognisiSubmission::STATUS_DRAFT) {
                throw new HttpException(403, 'Tendik hanya dapat mengajukan pengajuan berstatus Draft.');
            }

            if (!in_array($locked->status, [
                DynamicRekognisiSubmission::STATUS_DRAFT,
                DynamicRekognisiSubmission::STATUS_DITOLAK,
                DynamicRekognisiSubmission::STATUS_DISETUJUI,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan berstatus Diajukan sedang menunggu verifikasi dan tidak dapat diajukan ulang.',
                ]);
            }

            // L1: Pastikan seluruh field dokumen wajib memiliki minimal 1 dokumen aktif sebelum pengajuan dikirim
            app(DynamicCustomFieldFileService::class)->assertRequiredFileFieldsSatisfied($definition, $locked);

            $isResubmit = in_array($locked->status, [
                DynamicRekognisiSubmission::STATUS_DITOLAK,
                DynamicRekognisiSubmission::STATUS_DISETUJUI,
            ], true);

            $locked->status = DynamicRekognisiSubmission::STATUS_DIAJUKAN;
            $locked->save();

            $this->storeWorkflowComment(
                $locked,
                $actor,
                $isResubmit
                    ? DynamicRekognisiComment::TYPE_STATUS_RESUBMITTED
                    : DynamicRekognisiComment::TYPE_STATUS_SUBMITTED,
                $isResubmit
                    ? 'Pengajuan diajukan ulang untuk diverifikasi.'
                    : 'Pengajuan diajukan untuk diverifikasi.',
                false
            );

            $this->submissionService->syncComputedMetadata($locked, $definition);

            return [
                'submission' => $locked->fresh(['dosen.user', 'formDefinition']),
                'is_resubmit' => $isResubmit,
            ];
        });

        /** @var DynamicRekognisiSubmission $updated */
        $updated = $transitionMeta['submission'];
        $isResubmit = (bool) $transitionMeta['is_resubmit'];

        $senderName = $this->resolveActorName($actor);
        $senderProfile = $this->resolveActorProfile($actor);
        $label = $updated->summary_title
            ? $definition->name . ' "' . $updated->summary_title . '"'
            : $definition->name;
        $notifText = $isResubmit
            ? 'Data ' . $label . ' telah diajukan ulang untuk diperiksa.'
            : 'Data ' . $label . ' telah diajukan untuk diperiksa.';

        User::notifyVerifiers(
            $updated->dosen_id,
            $senderName,
            $senderProfile,
            $notifText,
            $this->buildDetailNotificationUrl($definition, $updated)
        );

        return [
            'submission' => $updated,
            'is_resubmit' => $isResubmit,
        ];
    }

    /**
     * Setujui pengajuan (Diajukan -> Disetujui) secara transaksional dengan proteksi race condition.
     */
    public function approve(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        ?Request $request = null
    ): DynamicRekognisiSubmission {
        $this->ensureActiveCategory($definition);
        $this->ensureActorCanVerify($actor, $submission, $request);

        $updated = DB::transaction(function () use ($definition, $submission, $actor) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($locked->status, [
                DynamicRekognisiSubmission::STATUS_DIAJUKAN,
                DynamicRekognisiSubmission::STATUS_DITOLAK,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Diajukan atau Ditolak yang dapat disetujui.',
                ]);
            }

            $locked->status = DynamicRekognisiSubmission::STATUS_DISETUJUI;
            $locked->save();

            $this->storeWorkflowComment(
                $locked,
                $actor,
                DynamicRekognisiComment::TYPE_STATUS_APPROVED,
                'Pengajuan telah disetujui.',
                false
            );

            $this->submissionService->syncComputedMetadata($locked, $definition);

            return $locked->fresh(['dosen.user', 'formDefinition']);
        });

        $ownerUser = $updated->dosen?->user;
        if ($ownerUser) {
            $label = $updated->summary_title
                ? $definition->name . ' "' . $updated->summary_title . '"'
                : $definition->name;

            Notifikasi::create([
                'nama_pengirim' => $this->resolveActorName($actor),
                'profile_pengirim' => $this->resolveActorProfile($actor),
                'user_id' => $ownerUser->id,
                'komentar' => 'Data ' . $label . ' Anda telah disetujui, silakan cek detail pengajuan.',
                'created_at' => now(),
                'url' => $this->buildDetailNotificationUrl($definition, $updated),
            ]);
        }

        return $updated;
    }

    /**
     * Tolak pengajuan (Diajukan -> Ditolak) dengan alasan wajib dalam satu transaksi atomik.
     */
    public function reject(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        string $alasanPenolakan,
        ?Request $request = null
    ): DynamicRekognisiSubmission {
        $this->ensureActiveCategory($definition);
        $this->ensureActorCanVerify($actor, $submission, $request);

        $trimmedReason = trim($alasanPenolakan);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => ['Alasan penolakan wajib diisi.'],
            ]);
        }

        if (mb_strlen($trimmedReason) > 2000) {
            throw ValidationException::withMessages([
                'alasan_penolakan' => ['Alasan penolakan maksimal 2000 karakter.'],
            ]);
        }

        $updated = DB::transaction(function () use ($definition, $submission, $actor, $trimmedReason) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($locked->status, [
                DynamicRekognisiSubmission::STATUS_DIAJUKAN,
                DynamicRekognisiSubmission::STATUS_DISETUJUI,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus Diajukan atau Disetujui yang dapat ditolak.',
                ]);
            }

            $locked->status = DynamicRekognisiSubmission::STATUS_DITOLAK;
            $locked->save();

            $this->storeWorkflowComment(
                $locked,
                $actor,
                DynamicRekognisiComment::TYPE_REJECTION_REASON,
                $trimmedReason,
                true
            );

            $this->submissionService->syncComputedMetadata($locked, $definition);

            return $locked->fresh(['dosen.user', 'formDefinition']);
        });

        $ownerUser = $updated->dosen?->user;
        if ($ownerUser) {
            $label = $updated->summary_title
                ? $definition->name . ' "' . $updated->summary_title . '"'
                : $definition->name;

            Notifikasi::create([
                'nama_pengirim' => $this->resolveActorName($actor),
                'profile_pengirim' => $this->resolveActorProfile($actor),
                'user_id' => $ownerUser->id,
                'komentar' => 'Data ' . $label . ' Anda telah ditolak, silakan cek kembali alasan penolakan.',
                'created_at' => now(),
                'url' => $this->buildDetailNotificationUrl($definition, $updated),
            ]);
        }

        return $updated;
    }

    /**
     * Simpan catatan aktivitas workflow atau alasan penolakan ke `dynamic_rekognisi_comments`.
     * Dipisah menjadi protected agar rollback transaksi dapat diuji secara langsung.
     */
    protected function storeWorkflowComment(
        DynamicRekognisiSubmission $submission,
        User $actor,
        string $commentType,
        string $message,
        bool $isAlasanPenolakan
    ): DynamicRekognisiComment {
        $comment = new DynamicRekognisiComment();
        $comment->submission_id = $submission->id;
        $comment->user_id = $actor->id;
        $comment->nama_lengkap = $this->resolveActorName($actor);
        $comment->foto_profile = $this->resolveActorProfile($actor);
        $comment->komentar = $message;
        $comment->comment_type = $commentType;
        $comment->is_alasan_penolakan = $isAlasanPenolakan;
        $comment->save();

        return $comment;
    }

    private function ensureActiveCategory(FormDefinition $definition): void
    {
        if (!$definition->canAcceptNewSubmissions()) {
            throw new HttpException(
                403,
                'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga perubahan status tidak diizinkan.'
            );
        }
    }

    private function ensureActorCanSubmitRoleAndOwnership(
        User $actor,
        DynamicRekognisiSubmission $submission,
        ?Request $request
    ): void {
        if (!$actor->canAccessDynamicRekognisi()) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk mengajukan pengajuan ini.');
        }

        if ($actor->role === 'admin') {
            return;
        }

        if ($actor->role === 'tendik') {
            if ($submission->status === DynamicRekognisiSubmission::STATUS_DITOLAK) {
                throw new HttpException(403, 'Tendik hanya dapat mengajukan pengajuan berstatus Draft.');
            }

            return;
        }

        if (!$this->isSubmissionOwner($actor, $submission)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['owner', 'admin', 'tendik']);
            }
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk mengajukan pengajuan milik dosen lain.');
        }
    }

    private function ensureActorCanVerify(
        User $actor,
        DynamicRekognisiSubmission $submission,
        ?Request $request
    ): void {
        if (!$actor->canAccessDynamicRekognisi() || !$actor->canVerifyDosenId($submission->dosen_id)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['admin', 'penanggung_jawab']);
            }
            throw new HttpException(403, 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan ini.');
        }
    }

    private function isSubmissionOwner(User $user, DynamicRekognisiSubmission $submission): bool
    {
        $myDosenId = $user->dosen?->id;

        return $myDosenId !== null && (int) $myDosenId === (int) $submission->dosen_id;
    }

    private function resolveActorName(User $actor): string
    {
        if ($actor->role === 'admin') {
            return $actor->admin?->nama_lengkap ?? 'Admin';
        }

        if ($actor->role === 'penanggung_jawab') {
            return $actor->dosen?->nama_lengkap ?? 'Penanggung Jawab';
        }

        return $actor->displayName();
    }

    private function resolveActorProfile(User $actor): string
    {
        $profile = $actor->role === 'admin'
            ? $actor->admin?->foto_profile
            : $actor->dosen?->foto_profile;

        return !empty($profile) ? (string) $profile : 'storage/images/profiles/profile.jpeg';
    }

    /**
     * URL relatif tanpa leading slash agar kompatibel dengan navbar.blade.php (`"/" + url`).
     */
    private function buildDetailNotificationUrl(FormDefinition $definition, DynamicRekognisiSubmission $submission): string
    {
        return 'rekognisi-dinamis/' . $definition->slug . '/' . $submission->id;
    }
}
