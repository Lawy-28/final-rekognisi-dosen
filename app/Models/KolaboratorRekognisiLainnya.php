<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KolaboratorRekognisiLainnya extends Model
{
    use HasFactory;

    protected $table = 'kolaborator_rekognisi_lainnyas';

    protected $fillable = [
        'rekognisi_lainnya_id',
        'dosen_id',
        'claim_status',
        'claimed_at',
        'claim_note',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function rekognisiLainnya()
    {
        return $this->belongsTo(RekognisiLainnya::class);
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }
}

