<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarSertifikasi extends Model
{
    use HasFactory;

    protected $table = 'komentar_sertifikasis';

    protected $fillable = [
        'sertifikasi_id',
        'foto_profile',
        'nama_lengkap',
        'komentar',
    ];

    public function sertifikasi()
    {
        return $this->belongsTo(Sertifikasi::class, 'sertifikasi_id');
    }
}
