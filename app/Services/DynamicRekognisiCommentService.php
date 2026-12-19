<?php

namespace App\Services;

use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DynamicRekognisiCommentService
{
    public const MAX_COMMENT_LENGTH = 2000;

    /**
     * Periksa apakah pengguna berwenang menambahkan komentar biasa pada submission ini.
     * Mengikuti perilaku legacy (RekognisiController, PenghargaanController, PublikasiController):
     * hanya Admin operasional atau Penanggung Jawab yang lolos canVerifyDosenId() pada kategori aktif.
     */
    public function canAddComment(
        User $user,
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): bool {
        if (!$user->canAccessDynamicRekognisi() || !$definition->canAcceptNewSubmissions()) {
            return false;
        }

        return $user->canVerifyDosenId($submission->dosen_id);
    }

    /**
     * Periksa apakah pengguna berwenang menghapus komentar biasa pada submission ini.
     * Mengikuti perilaku legacy: hanya verifikator (Admin / PJ sesuai kewenangan prodi) pada kategori aktif.
     */
    public function canDeleteComment(
        User $user,
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): bool {
        if (!$user->canAccessDynamicRekognisi() || !$definition->canAcceptNewSubmissions()) {
            return false;
        }

        return $user->isVerifier() && $user->canVerifyDosenId($submission->dosen_id);
    }

    /**
     * Ambil daftar komentar biasa (terpisah dari workflow log dan alasan penolakan).
     *
     * @return Collection<int, DynamicRekognisiComment>
     */
    public function getRegularComments(DynamicRekognisiSubmission $submission): Collection
    {
        return DynamicRekognisiComment::deletableRegularComments()
            ->where('submission_id', $submission->id)
            ->with('user')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tambahkan komentar biasa secara transaksional, lalu kirim notifikasi setelah commit.
     */
    public function addComment(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        string $rawComment,
        ?Request $request = null
    ): DynamicRekognisiComment {
        $this->ensureActiveCategory($definition);
        $this->ensureActorCanVerifyComment($actor, $submission, $request, 'menambahkan komentar');

        $trimmedComment = trim($rawComment);
        if ($trimmedComment === '') {
            throw ValidationException::withMessages([
                'komentar' => ['Komentar wajib diisi.'],
            ]);
        }

        if (mb_strlen($trimmedComment) > self::MAX_COMMENT_LENGTH) {
            throw ValidationException::withMessages([
                'komentar' => ['Komentar maksimal ' . self::MAX_COMMENT_LENGTH . ' karakter.'],
            ]);
        }

        $comment = DB::transaction(function () use ($definition, $submission, $actor, $trimmedComment) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->storeRegularCommentRecord($locked, $actor, $trimmedComment);
        });

        $ownerUser = $submission->dosen?->user;
        if ($ownerUser && (int) $ownerUser->id !== (int) $actor->id) {
            $label = $submission->summary_title
                ? $definition->name . ' "' . $submission->summary_title . '"'
                : $definition->name;

            Notifikasi::create([
                'nama_pengirim' => $this->resolveActorName($actor),
                'profile_pengirim' => $this->resolveActorProfile($actor),
                'user_id' => $ownerUser->id,
                'komentar' => 'Data ' . $label . ' Anda mendapatkan komentar baru: "' . Str::limit($trimmedComment, 80) . '", silakan cek detail pengajuan.',
                'created_at' => now(),
                'url' => $this->buildDetailNotificationUrl($definition, $submission),
            ]);
        }

        return $comment;
    }

    /**
     * Hapus satu komentar biasa milik submission ini tanpa melewati proteksi model-level 4B.2.
     */
    public function deleteComment(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        int $commentId,
        User $actor,
        ?Request $request = null
    ): void {
        $this->ensureActiveCategory($definition);

        if (!$actor->canAccessDynamicRekognisi() || !$actor->isVerifier() || !$actor->canVerifyDosenId($submission->dosen_id)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['admin', 'penanggung_jawab']);
            }
            throw new HttpException(403, 'Anda tidak memiliki izin untuk menghapus komentar pada pengajuan ini.');
        }

        DB::transaction(function () use ($definition, $submission, $commentId) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = DynamicRekognisiComment::query()
                ->where('submission_id', $locked->id)
                ->whereKey($commentId)
                ->first();

            if (!$existing) {
                throw new HttpException(404, 'Komentar tidak ditemukan pada pengajuan ini.');
            }

            if ($existing->isWorkflowLog()) {
                throw new HttpException(403, 'Catatan riwayat workflow dan alasan penolakan tidak boleh dihapus.');
            }

            $deletable = DynamicRekognisiComment::deletableRegularComments()
                ->where('submission_id', $locked->id)
                ->whereKey($commentId)
                ->first();

            if (!$deletable) {
                throw new HttpException(403, 'Komentar ini tidak dapat dihapus.');
            }

            // Wajib single-model delete agar event deleting pada model DynamicRekognisiComment tetap berjalan.
            $deletable->delete();
        });
    }

    /**
     * Dipisah menjadi protected agar rollback transaksi dapat diuji secara langsung pada regression test.
     */
    protected function storeRegularCommentRecord(
        DynamicRekognisiSubmission $submission,
        User $actor,
        string $trimmedComment
    ): DynamicRekognisiComment {
        $comment = new DynamicRekognisiComment();
        $comment->submission_id = $submission->id;
        $comment->user_id = $actor->id;
        $comment->nama_lengkap = $this->resolveActorName($actor);
        $comment->foto_profile = $this->resolveActorProfile($actor);
        $comment->komentar = $trimmedComment;
        $comment->comment_type = DynamicRekognisiComment::TYPE_COMMENT;
        $comment->is_alasan_penolakan = false;
        $comment->save();

        return $comment;
    }

    private function ensureActiveCategory(FormDefinition $definition): void
    {
        if (!$definition->canAcceptNewSubmissions()) {
            throw new HttpException(
                403,
                'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga perubahan komentar tidak diizinkan.'
            );
        }
    }

    private function ensureActorCanVerifyComment(
        User $actor,
        DynamicRekognisiSubmission $submission,
        ?Request $request,
        string $actionLabel
    ): void {
        if (!$actor->canAccessDynamicRekognisi() || !$actor->canVerifyDosenId($submission->dosen_id)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['admin', 'penanggung_jawab']);
            }
            throw new HttpException(403, 'Anda tidak memiliki kewenangan untuk ' . $actionLabel . ' pada pengajuan ini.');
        }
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

    private function buildDetailNotificationUrl(FormDefinition $definition, DynamicRekognisiSubmission $submission): string
    {
        return 'rekognisi-dinamis/' . $definition->slug . '/' . $submission->id;
    }
}
