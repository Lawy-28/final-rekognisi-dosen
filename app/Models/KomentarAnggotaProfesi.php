<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarAnggotaProfesi extends Model
{
    use HasFactory;

    protected $table = 'komentar_anggota_profesis';

    protected $fillable = [
        'anggota_profesi_id',
        'user_id',
        'foto_profile',
        'nama_lengkap',
        'komentar',
        'is_alasan_penolakan',
    ];

    protected $casts = [
        'is_alasan_penolakan' => 'boolean',
    ];

    public function anggotaProfesi()
    {
        return $this->belongsTo(AnggotaProfesi::class, 'anggota_profesi_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
