<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KolaboratorAnggotaProfesi extends Model
{
    use HasFactory;

    protected $table = 'kolaborator_anggota_profesis';

    protected $fillable = [
        'anggota_profesi_id',
        'dosen_id',
        'claim_status',
        'claimed_at',
        'claim_note',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function anggotaProfesi()
    {
        return $this->belongsTo(AnggotaProfesi::class, 'anggota_profesi_id');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}
