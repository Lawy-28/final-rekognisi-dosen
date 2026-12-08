<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Publikasi extends Model
{
    use HasFactory;
    protected $table = 'publikasi';

    protected $fillable = [
        'dosen_id',
        'nama_dosen',
        'kontributor',
        'tahun',
        'judul',
        'jenis',
        'tingkat_rekognisi',
        'penerbit',
        'link_publikasi',
        'status',
        'created_by',
    ];

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function filePublikasi()
    {
        return $this->hasMany(FilePublikasi::class);
    }

    public function komentarPublikasi()
    {
        return $this->hasMany(KomentarPublikasi::class);
    }

    public function kolaboratorPublikasi()
    {
        return $this->belongsToMany(Dosen::class, 'kolaborator_publikasi');
    }

    public function dynamicFieldValues()
    {
        return $this->morphMany(DynamicFieldValue::class, 'entity');
    }
}
