<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AnggotaProfesi extends Model
{
    use HasFactory;

    protected $table = 'anggota_profesis';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'nama_organisasi',
        'jenis_organisasi',
        'peran_jabatan',
        'periode_keanggotaan',
        'instansi_profesi',
        'bukti_anggota_profesi',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function fileAnggotaProfesi()
    {
        return $this->hasMany(FileAnggotaProfesi::class, 'anggota_profesi_id');
    }

    public function komentar()
    {
        return $this->hasMany(KomentarAnggotaProfesi::class, 'anggota_profesi_id');
    }

    public function kolaborator()
    {
        return $this->hasMany(KolaboratorAnggotaProfesi::class, 'anggota_profesi_id');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}
