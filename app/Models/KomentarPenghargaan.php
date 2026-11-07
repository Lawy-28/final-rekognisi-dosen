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
        'foto_profile',
        'nama_lengkap',
        'komentar',
    ];

    public function penghargaan()
    {
        return $this->belongsTo(Penghargaan::class, 'penghargaan_id');
    }
}
