<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RekognisiLainnya extends Model
{
    use HasFactory;

    protected $table = 'rekognisi_lainnyas';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'judul_rekognisi',
        'tahun_rekognisi',
        'tingkat_rekognisi',
        'penyelenggara_rekognisi',
        'bukti_rekognisi',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}

