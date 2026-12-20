<?php

namespace App\Models;

use App\Services\FeedbackReportService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackReportPhoto extends Model
{
    protected $table = 'feedback_report_photos';

    protected $fillable = [
        'feedback_report_id',
        'original_name',
        'file_path',
        'disk',
        'mime_type',
        'size',
        'sort_order',
    ];

    protected $casts = [
        'feedback_report_id' => 'integer',
        'size' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Catatan: Event deleting berjalan untuk penghapusan model via Eloquent ($photo->delete()).
     * Operasi mass delete via query builder atau DB cascade tidak memicu event Eloquent ini.
     */
    protected static function booted(): void
    {
        static::deleting(function (FeedbackReportPhoto $photo): void {
            FeedbackReportService::deleteStoredPhotoFile($photo);
        });
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(FeedbackReport::class, 'feedback_report_id');
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
