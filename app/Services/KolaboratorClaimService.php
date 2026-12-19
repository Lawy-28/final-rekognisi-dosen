<?php

namespace App\Services;

use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiSubmission;
use App\Models\Hki;
use App\Models\KolaboratorAnggotaProfesi;
use App\Models\KolaboratorHki;
use App\Models\KolaboratorPenelitian;
use App\Models\KolaboratorPengabdian;
use App\Models\KolaboratorPenghargaan;
use App\Models\KolaboratorPublikasi;
use App\Models\KolaboratorRekognisi;
use App\Models\KolaboratorRekognisiLainnya;
use App\Models\KolaboratorSertifikasi;
use App\Models\KolaboratorVisitingLecture;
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
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpKernel\Exception\HttpException;

class KolaboratorClaimService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_REJECTED = 'rejected';

    /**
     * Peta konfigurasi seluruh modul yang mendukung kolaborator.
     *
     * @var array<string, array<string, string>>
     */
    public const MODULES = [
        'rekognisi' => [
            'collab_model' => KolaboratorRekognisi::class,
            'collab_table' => 'kolaborator_rekognisi',
            'parent_model' => Rekognisi::class,
            'parent_fk' => 'rekognisi_id',
            'label' => 'Rekognisi',
            'title_column' => 'bentuk_rekognisi',
            'url_prefix' => 'detail-rekognisi/',
        ],
        'rekognisi_lainnya' => [
            'collab_model' => KolaboratorRekognisiLainnya::class,
            'collab_table' => 'kolaborator_rekognisi_lainnyas',
            'parent_model' => RekognisiLainnya::class,
            'parent_fk' => 'rekognisi_lainnya_id',
            'label' => 'Rekognisi Lainnya',
            'title_column' => 'judul_rekognisi',
            'url_prefix' => 'rekognisi-lainnya/',
        ],
        'publikasi' => [
            'collab_model' => KolaboratorPublikasi::class,
            'collab_table' => 'kolaborator_publikasi',
            'parent_model' => Publikasi::class,
            'parent_fk' => 'publikasi_id',
            'label' => 'Publikasi',
            'title_column' => 'judul',
            'url_prefix' => 'detail-publikasi/',
        ],
        'penelitian' => [
            'collab_model' => KolaboratorPenelitian::class,
            'collab_table' => 'kolaborator_penelitian',
            'parent_model' => Penelitian::class,
            'parent_fk' => 'penelitian_id',
            'label' => 'Penelitian',
            'title_column' => 'judul',
            'url_prefix' => 'detail-penelitian/',
        ],
        'pengabdian' => [
            'collab_model' => KolaboratorPengabdian::class,
            'collab_table' => 'kolaborator_pengabdian',
            'parent_model' => Pengabdian::class,
            'parent_fk' => 'pengabdian_id',
            'label' => 'Pengabdian',
            'title_column' => 'judul',
            'url_prefix' => 'detail-pengabdian/',
        ],
        'hki' => [
            'collab_model' => KolaboratorHki::class,
            'collab_table' => 'kolaborator_hki',
            'parent_model' => Hki::class,
            'parent_fk' => 'hki_id',
            'label' => 'HKI',
            'title_column' => 'judul',
            'url_prefix' => 'detail-hki/',
        ],
        'visiting_lecture' => [
            'collab_model' => KolaboratorVisitingLecture::class,
            'collab_table' => 'kolaborator_visiting_lectures',
            'parent_model' => VisitingLecture::class,
            'parent_fk' => 'visiting_lecture_id',
            'label' => 'Visiting Lecture',
            'title_column' => 'judul_kegiatan',
            'url_prefix' => 'detail-visiting-lecture/',
        ],
        'penghargaan' => [
            'collab_model' => KolaboratorPenghargaan::class,
            'collab_table' => 'kolaborator_penghargaans',
            'parent_model' => Penghargaan::class,
            'parent_fk' => 'penghargaan_id',
            'label' => 'Penghargaan',
            'title_column' => 'nama_penghargaan',
            'url_prefix' => 'detail-penghargaan/',
        ],
        'sertifikasi' => [
            'collab_model' => KolaboratorSertifikasi::class,
            'collab_table' => 'kolaborator_sertifikasis',
            'parent_model' => Sertifikasi::class,
            'parent_fk' => 'sertifikasi_id',
            'label' => 'Sertifikasi',
            'title_column' => 'jenis_sertifikasi',
            'url_prefix' => 'detail-sertifikasi/',
        ],
        'anggota_profesi' => [
            'collab_model' => KolaboratorAnggotaProfesi::class,
            'collab_table' => 'kolaborator_anggota_profesis',
            'parent_model' => AnggotaProfesi::class,
            'parent_fk' => 'anggota_profesi_id',
            'label' => 'Anggota Profesi',
            'title_column' => 'nama_organisasi',
            'url_prefix' => 'detail-anggota-profesi/',
        ],
        'dynamic' => [
            'collab_model' => DynamicRekognisiCollaborator::class,
            'collab_table' => 'dynamic_rekognisi_collaborators',
            'parent_model' => DynamicRekognisiSubmission::class,
            'parent_fk' => 'submission_id',
            'label' => 'Rekognisi',
            'title_column' => 'summary_title',
            'url_prefix' => 'rekognisi-dinamis/',
        ],
    ];

    /**
     * Kirim notifikasi undangan kolaborator atas nama dosen lain.
     */
    public static function notifyInvited(
        User $actor,
        Dosen $targetDosen,
        string $module,
        Model $parent,
        ?string $customUrl = null,
        ?string $customLabel = null
    ): void {
        $targetUser = $targetDosen->user;
        if (!$targetUser || (int) $targetUser->id === (int) $actor->id) {
            return;
        }

        $meta = self::MODULES[$module] ?? null;
        $label = $customLabel ?: ($meta['label'] ?? 'Rekognisi');
        $url = $customUrl ?: self::resolveDetailUrl($module, $parent);
        $actorName = self::resolveUserDisplayName($actor);

        $komentar = "Anda telah diundang sebagai kolaborator {$label}. Silakan buka detail atau klik notifikasi ini.";

        Notifikasi::create([
            'nama_pengirim' => $actorName,
            'profile_pengirim' => self::resolveUserProfile($actor),
            'user_id' => $targetUser->id,
            'komentar' => $komentar,
            'created_at' => now(),
            'url' => $url,
        ]);
    }

    /**
     * Proses keputusan klaim atau penolakan oleh kolaborator itu sendiri.
     *
     * @return array{
     *     status: string,
     *     message: string,
     *     claim_status: string,
     *     claimed_at: string|null,
     *     claim_note: string|null,
     *     badge: array<string, string>
     * }
     */
    public static function respond(
        User $actor,
        string $module,
        int $collaboratorId,
        string $decision,
        ?string $note = null
    ): array {
        if (!isset(self::MODULES[$module])) {
            throw new HttpException(404, 'Modul kolaborator tidak dikenali.');
        }

        if (!in_array($decision, [self::STATUS_CLAIMED, self::STATUS_REJECTED], true)) {
            throw new HttpException(422, 'Keputusan kolaborator tidak valid.');
        }

        $meta = self::MODULES[$module];
        /** @var class-string<Model> $collabModel */
        $collabModel = $meta['collab_model'];
        /** @var class-string<Model> $parentModel */
        $parentModel = $meta['parent_model'];

        $collab = $collabModel::find($collaboratorId);
        if (!$collab) {
            throw new HttpException(404, 'Data kolaborator tidak ditemukan.');
        }

        if (!self::isCollaboratorSelf($actor, $collab, $module)) {
            throw new HttpException(403, 'Hanya dosen kolaborator yang bersangkutan yang dapat mengklaim atau menolak kolaborasi ini.');
        }

        $parentId = (int) $collab->{$meta['parent_fk']};
        $parent = $module === 'dynamic'
            ? DynamicRekognisiSubmission::with(['formDefinition', 'dosen.user'])->find($parentId)
            : $parentModel::find($parentId);

        if (!$parent) {
            throw new HttpException(404, 'Data rekognisi terkait tidak ditemukan.');
        }

        $cleanNote = $note !== null ? trim($note) : null;
        if ($cleanNote === '') {
            $cleanNote = null;
        }

        $collab->claim_status = $decision;
        $collab->claimed_at = now();
        $collab->claim_note = $decision === self::STATUS_REJECTED ? $cleanNote : null;
        $collab->save();

        self::notifyOwnerDecision($actor, $module, $parent, $decision, $cleanNote);

        $message = $decision === self::STATUS_CLAIMED
            ? 'Kolaborasi berhasil diklaim. Rekognisi ini kini masuk ke daftar dan statistik Anda.'
            : 'Pencantuman kolaborasi telah ditolak. Rekognisi ini tidak akan dihitung pada data Anda.';

        return [
            'status' => 'ok',
            'message' => $message,
            'claim_status' => $decision,
            'claimed_at' => $collab->claimed_at?->format('d M Y H:i'),
            'claim_note' => $collab->claim_note,
            'badge' => self::statusBadgeMeta($decision),
        ];
    }

    /**
     * Metadata tampilan badge status klaim untuk konsistensi UI di seluruh halaman detail.
     *
     * @return array{status: string, label: string, bg: string, color: string, border: string}
     */
    public static function statusBadgeMeta(?string $status): array
    {
        $normalized = $status ?: self::STATUS_CLAIMED;

        return match ($normalized) {
            self::STATUS_PENDING => [
                'status' => self::STATUS_PENDING,
                'label' => 'Menunggu Konfirmasi',
                'bg' => '#F8FAFC',
                'color' => '#64748B',
                'border' => '#CBD5E1',
            ],
            self::STATUS_REJECTED => [
                'status' => self::STATUS_REJECTED,
                'label' => 'Ditolak',
                'bg' => '#FEF2F2',
                'color' => '#991B1B',
                'border' => '#FECACA',
            ],
            default => [
                'status' => self::STATUS_CLAIMED,
                'label' => 'Diklaim',
                'bg' => '#F0FDF4',
                'color' => '#166534',
                'border' => '#BBF7D0',
            ],
        };
    }

    /**
     * Periksa apakah user login adalah kolaborator pemilik baris kolaborasi ini.
     */
    public static function isCollaboratorSelf(User $user, Model $collab, string $module): bool
    {
        if ($module === 'dynamic' && isset($collab->user_id) && (int) $collab->user_id === (int) $user->id) {
            return true;
        }

        $myDosenId = $user->dosen?->id;

        return $myDosenId !== null && (int) $collab->dosen_id === (int) $myDosenId;
    }

    /**
     * Kirim notifikasi balik ke pemilik pengajuan saat kolaborator mengklaim/menolak.
     */
    private static function notifyOwnerDecision(
        User $collaboratorUser,
        string $module,
        Model $parent,
        string $decision,
        ?string $note
    ): void {
        $ownerDosenId = (int) ($parent->dosen_id ?? 0);
        if ($ownerDosenId <= 0) {
            return;
        }

        $ownerDosen = Dosen::with('user')->find($ownerDosenId);
        $ownerUser = $ownerDosen?->user;
        if (!$ownerUser || (int) $ownerUser->id === (int) $collaboratorUser->id) {
            return;
        }

        $meta = self::MODULES[$module];
        $label = $module === 'dynamic' && $parent instanceof DynamicRekognisiSubmission
            ? ($parent->formDefinition?->name ?? 'Rekognisi')
            : $meta['label'];
        $title = self::resolveParentTitle($module, $parent);
        $subject = $title !== '' ? "{$label} \"{$title}\"" : $label;
        $collabName = self::resolveUserDisplayName($collaboratorUser);
        $url = self::resolveDetailUrl($module, $parent);

        if ($decision === self::STATUS_CLAIMED) {
            $komentar = "Telah mengklaim kolaborasi {$label}.";
        } else {
            $komentar = "Menolak kolaborasi {$label}"
                . ($note ? " (Alasan: \"{$note}\")." : '.');
        }

        Notifikasi::create([
            'nama_pengirim' => $collabName,
            'profile_pengirim' => self::resolveUserProfile($collaboratorUser),
            'user_id' => $ownerUser->id,
            'komentar' => $komentar,
            'created_at' => now(),
            'url' => $url,
        ]);
    }

    private static function resolveParentTitle(string $module, Model $parent): string
    {
        $col = self::MODULES[$module]['title_column'] ?? 'judul';
        $raw = (string) ($parent->{$col} ?? '');

        return trim($raw);
    }

    private static function resolveDetailUrl(string $module, Model $parent): string
    {
        if ($module === 'dynamic' && $parent instanceof DynamicRekognisiSubmission) {
            $slug = $parent->formDefinition?->slug ?? '';
            return 'rekognisi-dinamis/' . $slug . '/' . $parent->id;
        }

        $prefix = self::MODULES[$module]['url_prefix'] ?? '';

        return $prefix . $parent->id;
    }

    private static function resolveOwnerName(Model $parent, User $fallbackActor): string
    {
        if (!empty($parent->nama_dosen)) {
            return (string) $parent->nama_dosen;
        }

        if (!empty($parent->dosen_id)) {
            $owner = Dosen::find($parent->dosen_id);
            if ($owner && !empty($owner->nama_lengkap)) {
                return (string) $owner->nama_lengkap;
            }
        }

        return self::resolveUserDisplayName($fallbackActor);
    }

    private static function resolveUserDisplayName(User $user): string
    {
        if ($user->role === 'admin') {
            return $user->admin?->nama_lengkap ?? 'Admin';
        }

        return $user->displayName();
    }

    private static function resolveUserProfile(User $user): string
    {
        $profile = $user->role === 'admin'
            ? $user->admin?->foto_profile
            : $user->dosen?->foto_profile;

        return !empty($profile) ? (string) $profile : 'storage/images/profiles/profile.jpeg';
    }
}
