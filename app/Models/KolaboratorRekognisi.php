<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KolaboratorRekognisi extends Model
{
    use HasFactory;
    protected $table = 'kolaborator_rekognisi';

    protected $fillable = [
        'rekognisi_id',
        'dosen_id',
        'claim_status',
        'claimed_at',
        'claim_note',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function rekognisi()
    {
        return $this->belongsTo(Rekognisi::class);
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }
}
