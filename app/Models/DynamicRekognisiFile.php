<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DynamicRekognisiFile extends Model
{
    use SoftDeletes;

    protected $table = 'dynamic_rekognisi_files';

    /**
     * submission_id, form_field_id, dan uploaded_by tidak dimasukkan ke $fillable
     * agar selalu ditetapkan secara eksplisit oleh service/controller terotorisasi.
     */
    protected $fillable = [
        'disk',
        'nama_file',
        'file_path',
        'mime_type',
        'size',
    ];

    protected $attributes = [
        'disk' => 'local',
    ];

    protected function casts(): array
    {
        return [
            'submission_id' => 'integer',
            'form_field_id' => 'integer',
            'size' => 'integer',
            'uploaded_by' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(DynamicRekognisiSubmission::class, 'submission_id')->withTrashed();
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(FormField::class, 'form_field_id')->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
