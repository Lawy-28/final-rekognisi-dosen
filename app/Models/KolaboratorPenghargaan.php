<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KolaboratorPenghargaan extends Model
{
    use HasFactory;

    protected $table = 'kolaborator_penghargaans';

    protected $fillable = [
        'penghargaan_id',
        'dosen_id',
    ];

    public function penghargaan()
    {
        return $this->belongsTo(Penghargaan::class, 'penghargaan_id');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}
