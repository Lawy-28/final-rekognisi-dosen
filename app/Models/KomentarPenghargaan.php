<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarPenghargaan extends Model
{
    use HasFactory;

    protected $table = 'komentar_penghargaans';

    protected $fillable = [
        'penghargaan_id',
        'user_id',
        'foto_profile',
        'nama_lengkap',
        'komentar',
        'is_alasan_penolakan',
    ];

    protected $casts = [
        'is_alasan_penolakan' => 'boolean',
    ];

    public function penghargaan()
    {
        return $this->belongsTo(Penghargaan::class, 'penghargaan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
