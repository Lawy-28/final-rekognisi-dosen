<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Sertifikasi extends Model
{
    use HasFactory;

    protected $table = 'sertifikasis';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'jenis_sertifikasi',
        'no_registrasi_pendidik',
        'no_sk',
        'tingkat_rekognisi',
        'tahun_sertifikasi',
        'bukti_sertifikasi',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function fileSertifikasi()
    {
        return $this->hasMany(FileSertifikasi::class, 'sertifikasi_id');
    }

    public function komentar()
    {
        return $this->hasMany(KomentarSertifikasi::class, 'sertifikasi_id');
    }

    public function kolaborator()
    {
        return $this->hasMany(KolaboratorSertifikasi::class, 'sertifikasi_id');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}
