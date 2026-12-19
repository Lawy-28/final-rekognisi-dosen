<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Penghargaan extends Model
{
    use HasFactory;

    protected $table = 'penghargaans';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'nama_penghargaan',
        'jenis_penghargaan',
        'instansi_pemberi',
        'tingkat_penghargaan',
        'tahun',
        'bukti_penghargaan',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function filePenghargaan()
    {
        return $this->hasMany(FilePenghargaan::class, 'penghargaan_id');
    }

    public function komentar()
    {
        return $this->hasMany(KomentarPenghargaan::class, 'penghargaan_id');
    }

    public function kolaborator()
    {
        return $this->hasMany(KolaboratorPenghargaan::class, 'penghargaan_id');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}
