<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class DynamicRekognisiSubmission extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'Draft';
    public const STATUS_DIAJUKAN = 'Diajukan';
    public const STATUS_DISETUJUI = 'Disetujui';
    public const STATUS_DITOLAK = 'Ditolak';

    /**
     * Status yang kompatibel dengan workflow 10 kategori rekognisi bawaan.
     *
     * @var list<string>
     */
    public const VALID_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_DIAJUKAN,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
    ];

    protected $table = 'dynamic_rekognisi_submissions';

    /**
     * Metadata sensitif (form_definition_id, dosen_id, status, created_by, schema_version,
     * schema_snapshot, search_text) sengaja TIDAK dimasukkan ke $fillable agar tidak bisa
     * dimanipulasi via mass assignment.
     */
    protected $fillable = [
        'nama_dosen',
        'event_year',
        'summary_title',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'schema_version' => 1,
    ];

    protected function casts(): array
    {
        return [
            'form_definition_id' => 'integer',
            'dosen_id' => 'integer',
            'event_year' => 'integer',
            'schema_version' => 'integer',
            'schema_snapshot' => 'array',
            'created_by' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Saat pengajuan baru dibuat: validasi kategori aktif/tidak arsip & buat schema snapshot otomatis.
        static::creating(function (self $submission): void {
            $definition = $submission->form_definition_id
                ? FormDefinition::find($submission->form_definition_id)
                : null;

            if (!$definition) {
                throw new LogicException('Kategori rekognisi tidak ditemukan untuk pengajuan baru.');
            }

            if (!$definition->canAcceptNewSubmissions()) {
                throw new LogicException(
                    'Kategori rekognisi sedang nonaktif atau diarsipkan dan tidak dapat menerima pengajuan baru.'
                );
            }

            if ($submission->schema_snapshot === null) {
                $submission->captureSchemaSnapshot($definition);
            }
        });

        // Lindungi schema_snapshot historis agar tidak tertimpa saat pengajuan diedit.
        static::updating(function (self $submission): void {
            $originalSnapshot = $submission->getOriginal('schema_snapshot');
            if ($originalSnapshot !== null && $submission->isDirty('schema_snapshot')) {
                throw new LogicException(
                    'Schema snapshot historis tidak boleh ditimpa ketika pengajuan diedit.'
                );
            }
        });

        // Soft delete menjaga seluruh data historis; hanya setelah forceDelete benar-benar berhasil
        // (tidak diblokir FK restrictOnDelete) barulah nilai polimorfik dibersihkan.
        static::forceDeleted(function (self $submission): void {
            DynamicFieldValue::where('entity_type', self::class)
                ->where('entity_id', $submission->id)
                ->delete();
        });
    }

    public function formDefinition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class, 'form_definition_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fieldValues(): MorphMany
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }

    public function dynamicFieldValues(): MorphMany
    {
        return $this->fieldValues();
    }

    public function files(): HasMany
    {
        return $this->hasMany(DynamicRekognisiFile::class, 'submission_id');
    }

    public function collaborators(): HasMany
    {
        return $this->hasMany(DynamicRekognisiCollaborator::class, 'submission_id');
    }

    public function collaboratorUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'dynamic_rekognisi_collaborators', 'submission_id', 'user_id')
            ->withPivot(['dosen_id', 'added_by'])
            ->withTimestamps();
    }

    public function collaboratorDosens(): BelongsToMany
    {
        return $this->belongsToMany(Dosen::class, 'dynamic_rekognisi_collaborators', 'submission_id', 'dosen_id')
            ->withPivot(['user_id', 'added_by'])
            ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DynamicRekognisiComment::class, 'submission_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * Rekam versi & snapshot struktur form saat pengajuan dibuat.
     * Jika snapshot sudah tersedia, tidak membuat ulang secara sembarangan.
     */
    public function captureSchemaSnapshot(?FormDefinition $definition = null): void
    {
        if ($this->schema_snapshot !== null) {
            return;
        }

        $def = $definition ?? $this->formDefinition;
        if (!$def) {
            return;
        }

        $this->schema_version = max(1, (int) ($def->schema_version ?: 1));
        $this->schema_snapshot = $def->buildSchemaSnapshot();
    }

    /**
     * Daftar dosen_id kolaborator untuk kompatibilitas langsung dengan User::canAccessSubmission().
     *
     * @return list<int>
     */
    public function collaboratorDosenIds(): array
    {
        return $this->collaborators()
            ->whereNotNull('dosen_id')
            ->pluck('dosen_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Ringkasan waktu & riwayat aktivitas workflow dari `dynamic_rekognisi_comments` (tanpa migration tambahan).
     * Riwayat penolakan sebelumnya tetap tersimpan utuh meskipun submission diajukan ulang.
     *
     * @return array{
     *     first_submitted_at: ?\Illuminate\Support\Carbon,
     *     last_submitted_at: ?\Illuminate\Support\Carbon,
     *     resubmitted_at: ?\Illuminate\Support\Carbon,
     *     approved_at: ?\Illuminate\Support\Carbon,
     *     approved_by: ?array{user_id: ?int, nama_lengkap: string},
     *     last_rejected_at: ?\Illuminate\Support\Carbon,
     *     rejection_history: array<int, array{id: int, user_id: ?int, nama_lengkap: string, reason: string, rejected_at: ?\Illuminate\Support\Carbon}>,
     *     activity_log: array<int, array{id: int, type: string, user_id: ?int, nama_lengkap: string, message: string, created_at: ?\Illuminate\Support\Carbon}>
     * }
     */
    public function workflowTimestamps(): array
    {
        $events = $this->comments()
            ->whereIn('comment_type', DynamicRekognisiComment::WORKFLOW_LOG_TYPES)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $submittedEvents = $events->whereIn('comment_type', [
            DynamicRekognisiComment::TYPE_STATUS_SUBMITTED,
            DynamicRekognisiComment::TYPE_STATUS_RESUBMITTED,
        ])->values();

        $resubmittedEvents = $events->where('comment_type', DynamicRekognisiComment::TYPE_STATUS_RESUBMITTED)->values();
        $approvedEvent = $events->where('comment_type', DynamicRekognisiComment::TYPE_STATUS_APPROVED)->last();
        $rejectionEvents = $events->where('comment_type', DynamicRekognisiComment::TYPE_REJECTION_REASON)->values();

        return [
            'first_submitted_at' => $submittedEvents->first()?->created_at,
            'last_submitted_at' => $submittedEvents->last()?->created_at,
            'resubmitted_at' => $resubmittedEvents->last()?->created_at,
            'approved_at' => $approvedEvent?->created_at,
            'approved_by' => $approvedEvent ? [
                'user_id' => $approvedEvent->user_id,
                'nama_lengkap' => $approvedEvent->nama_lengkap,
            ] : null,
            'last_rejected_at' => $rejectionEvents->last()?->created_at,
            'rejection_history' => $rejectionEvents->map(fn (DynamicRekognisiComment $c) => [
                'id' => $c->id,
                'user_id' => $c->user_id,
                'nama_lengkap' => $c->nama_lengkap,
                'reason' => $c->komentar,
                'rejected_at' => $c->created_at,
            ])->all(),
            'activity_log' => $events->map(fn (DynamicRekognisiComment $c) => [
                'id' => $c->id,
                'type' => $c->comment_type,
                'user_id' => $c->user_id,
                'nama_lengkap' => $c->nama_lengkap,
                'message' => $c->komentar,
                'created_at' => $c->created_at,
            ])->all(),
        ];
    }
}
