<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Rekognisi extends Model
{
    use HasFactory;
    protected $table = 'rekognisi';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'kategori',
        'bentuk_rekognisi',
        'tahun',
        'penyelenggara',
        'tingkat',
        'status',
        'judul',
        'kontributor',
        'jenis',
        'penerbit',
        'jabatan',
        'dana',
        'sumber',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function fileRekognisi()
    {
        return $this->hasMany(FileRekognisi::class);
    }

    public function komentarRekognisi()
    {
        return $this->hasMany(KomentarRekognisi::class);
    }

    public function kolaboratorRekognisi()
    {
        return $this->belongsToMany(Dosen::class, 'kolaborator_publikasi');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}
