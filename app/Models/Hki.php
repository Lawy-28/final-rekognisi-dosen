<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Hki extends Model
{
    use HasFactory;
    protected $table = 'hki';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'hak_cipta',
        'tahun',
        'judul',
        'jenis',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function fileHki()
    {
        return $this->hasMany(FileHki::class);
    }

    public function komentarHki()
    {
        return $this->hasMany(KomentarHki::class);
    }

    public function kolaboratorHki()
    {
        return $this->belongsToMany(Dosen::class, 'kolaborator_hki');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}
