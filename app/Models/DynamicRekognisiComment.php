<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class DynamicRekognisiComment extends Model
{
    public const TYPE_COMMENT = 'comment';
    public const TYPE_REJECTION_REASON = 'rejection_reason';
    public const TYPE_STATUS_SUBMITTED = 'status_submitted';
    public const TYPE_STATUS_RESUBMITTED = 'status_resubmitted';
    public const TYPE_STATUS_APPROVED = 'status_approved';

    /**
     * Jenis entri yang merekam jejak waktu & aktivitas workflow (tidak dapat dihapus sebagai komentar biasa).
     *
     * @var list<string>
     */
    public const WORKFLOW_LOG_TYPES = [
        self::TYPE_STATUS_SUBMITTED,
        self::TYPE_STATUS_RESUBMITTED,
        self::TYPE_STATUS_APPROVED,
        self::TYPE_REJECTION_REASON,
    ];

    protected $table = 'dynamic_rekognisi_comments';

    /**
     * submission_id, user_id, comment_type, dan is_alasan_penolakan tidak dimasukkan ke $fillable
     * agar jenis komentar/alasan penolakan hanya ditetapkan secara eksplisit oleh workflow verifikasi.
     */
    protected $fillable = [
        'nama_lengkap',
        'foto_profile',
        'komentar',
    ];

    protected $attributes = [
        'comment_type' => self::TYPE_COMMENT,
        'is_alasan_penolakan' => false,
    ];

    protected function casts(): array
    {
        return [
            'submission_id' => 'integer',
            'user_id' => 'integer',
            'is_alasan_penolakan' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // L1: Proteksi model-level (fail-closed) agar log workflow dan alasan penolakan
        // tidak dapat dihapus melalui Eloquent delete()/forceDelete().
        static::deleting(function (self $comment): void {
            if ($comment->isWorkflowLog()) {
                throw new LogicException(
                    'Catatan riwayat workflow dan alasan penolakan tidak boleh dihapus.'
                );
            }
        });
    }

    /**
     * Fail-closed: hanya komentar biasa (TYPE_COMMENT & bukan alasan penolakan) yang boleh dihapus.
     */
    public function isWorkflowLog(): bool
    {
        return (bool) $this->is_alasan_penolakan
            || in_array((string) $this->comment_type, self::WORKFLOW_LOG_TYPES, true)
            || (string) $this->comment_type !== self::TYPE_COMMENT;
    }

    /**
     * Scope khusus komentar biasa yang boleh dikelola/dihapus oleh fitur komentar (4B.3).
     */
    public function scopeDeletableRegularComments(Builder $query): Builder
    {
        return $query
            ->where('comment_type', self::TYPE_COMMENT)
            ->where('is_alasan_penolakan', false);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(DynamicRekognisiSubmission::class, 'submission_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
