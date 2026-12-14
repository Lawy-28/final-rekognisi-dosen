<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DynamicRekognisiCollaboratorService
{
    /**
     * Periksa apakah pengguna berwenang menambah/menghapus kolaborator pada submission ini.
     * Mengikuti perilaku legacy (RekognisiController, PenghargaanController, PublikasiController):
     * hanya Admin operasional atau Dosen pemilik submission pada kategori aktif.
     */
    public function canManageCollaborators(
        User $user,
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): bool {
        if (!$user->canAccessDynamicRekognisi() || !$definition->canAcceptNewSubmissions()) {
            return false;
        }

        return $user->role === 'admin' || $this->isSubmissionOwner($user, $submission);
    }

    /**
     * Ambil daftar kolaborator pada submission beserta relasi dosen dan user.
     *
     * @return Collection<int, DynamicRekognisiCollaborator>
     */
    public function getCollaborators(DynamicRekognisiSubmission $submission): Collection
    {
        return DynamicRekognisiCollaborator::query()
            ->where('submission_id', $submission->id)
            ->with(['dosen', 'user', 'addedBy'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Tambahkan kolaborator baru secara transaksional, lalu kirim notifikasi setelah commit.
     */
    public function addCollaborator(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        int $targetDosenId,
        User $actor,
        ?Request $request = null
    ): DynamicRekognisiCollaborator {
        $this->ensureActiveCategory($definition);
        $this->ensureActorCanManage($actor, $submission, $request, 'menambahkan kolaborator');

        $targetDosen = $this->resolveTargetDosen($targetDosenId);
        if (!$targetDosen) {
            throw ValidationException::withMessages([
                'dosen_id' => ['Data dosen yang dipilih tidak ditemukan.'],
            ]);
        }

        if (!$targetDosen->user) {
            throw ValidationException::withMessages([
                'dosen_id' => ['Dosen yang dipilih tidak memiliki akun pengguna yang valid.'],
            ]);
        }

        if ((int) $targetDosen->id === (int) $submission->dosen_id) {
            throw ValidationException::withMessages([
                'dosen_id' => ['Pemilik pengajuan tidak dapat ditambahkan sebagai kolaborator pada pengajuannya sendiri.'],
            ]);
        }

        try {
            $collaborator = DB::transaction(function () use ($definition, $submission, $targetDosen, $actor) {
                $locked = DynamicRekognisiSubmission::query()
                    ->where('id', $submission->id)
                    ->where('form_definition_id', $definition->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $alreadyExists = DynamicRekognisiCollaborator::query()
                    ->where('submission_id', $locked->id)
                    ->where(function ($query) use ($targetDosen) {
                        $query->where('user_id', $targetDosen->user->id)
                            ->orWhere('dosen_id', $targetDosen->id);
                    })
                    ->exists();

                if ($alreadyExists) {
                    throw ValidationException::withMessages([
                        'dosen_id' => ['Dosen tersebut sudah menjadi kolaborator pada pengajuan ini.'],
                    ]);
                }

                return $this->storeCollaboratorRecord($locked, $targetDosen, $actor);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw ValidationException::withMessages([
                    'dosen_id' => ['Dosen tersebut sudah menjadi kolaborator pada pengajuan ini.'],
                ]);
            }

            throw $e;
        }

        $targetUser = $targetDosen->user;
        if ($targetUser && (int) $targetUser->id !== (int) $actor->id) {
            $label = $submission->summary_title
                ? $definition->name . ' "' . $submission->summary_title . '"'
                : $definition->name;

            Notifikasi::create([
                'nama_pengirim' => $this->resolveActorName($actor),
                'profile_pengirim' => $this->resolveActorProfile($actor),
                'user_id' => $targetUser->id,
                'komentar' => 'Anda telah ditambahkan sebagai kolaborator pada ' . $label . ', silakan cek detail pengajuan.',
                'created_at' => now(),
                'url' => $this->buildDetailNotificationUrl($definition, $submission),
            ]);
        }

        return $collaborator;
    }

    /**
     * Hapus kolaborator yang terikat pada submission ini (anti-IDOR lintas submission).
     */
    public function removeCollaborator(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        int $collaboratorId,
        User $actor,
        ?Request $request = null
    ): void {
        $this->ensureActiveCategory($definition);
        $this->ensureActorCanManage($actor, $submission, $request, 'menghapus kolaborator');

        DB::transaction(function () use ($definition, $submission, $collaboratorId) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            $collaborator = DynamicRekognisiCollaborator::query()
                ->where('submission_id', $locked->id)
                ->whereKey($collaboratorId)
                ->first();

            if (!$collaborator) {
                throw new HttpException(404, 'Kolaborator tidak ditemukan pada pengajuan ini.');
            }

            $collaborator->delete();
        });
    }

    protected function resolveTargetDosen(int $targetDosenId): ?Dosen
    {
        return Dosen::with('user')->find($targetDosenId);
    }

    /**
     * Dipisah menjadi protected agar rollback transaksi dapat diuji secara langsung pada regression test.
     * Penugasan dilakukan secara eksplisit karena $fillable model DynamicRekognisiCollaborator adalah kosong.
     */
    protected function storeCollaboratorRecord(
        DynamicRekognisiSubmission $submission,
        Dosen $targetDosen,
        User $actor
    ): DynamicRekognisiCollaborator {
        $collaborator = new DynamicRekognisiCollaborator();
        $collaborator->submission_id = $submission->id;
        $collaborator->user_id = $targetDosen->user->id;
        $collaborator->dosen_id = $targetDosen->id;
        $collaborator->added_by = $actor->id;
        $collaborator->save();

        return $collaborator;
    }

    private function ensureActiveCategory(FormDefinition $definition): void
    {
        if (!$definition->canAcceptNewSubmissions()) {
            throw new HttpException(
                403,
                'Kategori rekognisi sedang diarsipkan atau nonaktif sehingga pengelolaan kolaborator tidak diizinkan.'
            );
        }
    }

    private function ensureActorCanManage(
        User $actor,
        DynamicRekognisiSubmission $submission,
        ?Request $request,
        string $actionLabel
    ): void {
        if (!$actor->canAccessDynamicRekognisi() || ($actor->role !== 'admin' && !$this->isSubmissionOwner($actor, $submission))) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['admin', 'owner']);
            }
            throw new HttpException(403, 'Anda tidak memiliki akses untuk ' . $actionLabel . ' pada pengajuan ini.');
        }
    }

    private function isSubmissionOwner(User $user, DynamicRekognisiSubmission $submission): bool
    {
        $myDosenId = $user->dosen?->id;

        return $myDosenId !== null && (int) $myDosenId === (int) $submission->dosen_id;
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000'
            || $sqlState === '23505'
            || $driverCode === 1062
            || str_contains(strtolower($e->getMessage()), 'unique');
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
