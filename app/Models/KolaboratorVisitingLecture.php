<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KolaboratorVisitingLecture extends Model
{
    use HasFactory;

    protected $table = 'kolaborator_visiting_lectures';

    protected $fillable = [
        'visiting_lecture_id',
        'dosen_id',
        'claim_status',
        'claimed_at',
        'claim_note',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function visitingLecture()
    {
        return $this->belongsTo(VisitingLecture::class, 'visiting_lecture_id');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}

