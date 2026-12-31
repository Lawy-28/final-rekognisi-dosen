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
        'user_id',
        'foto_profile',
        'nama_lengkap',
        'komentar',
        'is_alasan_penolakan',
    ];

    protected $casts = [
        'is_alasan_penolakan' => 'boolean',
    ];

    public function sertifikasi()
    {
        return $this->belongsTo(Sertifikasi::class, 'sertifikasi_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
