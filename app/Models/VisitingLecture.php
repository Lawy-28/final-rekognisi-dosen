<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VisitingLecture extends Model
{
    use HasFactory;

    protected $table = 'visiting_lectures';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'judul_kegiatan',
        'institusi_tujuan',
        'tingkat_rekognisi',
        'topik',
        'tahun_kegiatan',
        'bukti_kegiatan',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function fileVisitingLecture()
    {
        return $this->hasMany(FileVisitingLecture::class, 'visiting_lecture_id');
    }

    public function komentar()
    {
        return $this->hasMany(KomentarVisitingLecture::class, 'visiting_lecture_id');
    }

    public function kolaborator()
    {
        return $this->hasMany(KolaboratorVisitingLecture::class, 'visiting_lecture_id');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}

