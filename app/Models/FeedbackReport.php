<?php

namespace App\Models;

use App\Services\FeedbackReportService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedbackReport extends Model
{
    protected $table = 'feedback_reports';

    protected $fillable = [
        'user_id',
        'reporter_name',
        'reporter_role',
        'description',
        'word_count',
        'page_url',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'word_count' => 'integer',
    ];

    /**
     * Catatan: Event deleting berjalan untuk penghapusan model via Eloquent ($report->delete()).
     * Operasi mass delete via query builder atau DB cascade tidak memicu event Eloquent ini.
     */
    protected static function booted(): void
    {
        static::deleting(function (FeedbackReport $report): void {
            $photos = $report->photos()->get();
            foreach ($photos as $photo) {
                FeedbackReportService::deleteStoredPhotoFile($photo);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(FeedbackReportPhoto::class, 'feedback_report_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function reporterRoleLabel(): string
    {
        return match ($this->reporter_role) {
            'admin' => 'Admin FTI',
            'penanggung_jawab' => 'Penanggung Jawab',
            'tendik' => 'Tendik',
            default => 'Dosen',
        };
    }
}
