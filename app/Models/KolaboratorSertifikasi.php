<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KolaboratorSertifikasi extends Model
{
    use HasFactory;

    protected $table = 'kolaborator_sertifikasis';

    protected $fillable = [
        'sertifikasi_id',
        'dosen_id',
        'claim_status',
        'claimed_at',
        'claim_note',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function sertifikasi()
    {
        return $this->belongsTo(Sertifikasi::class, 'sertifikasi_id');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}
