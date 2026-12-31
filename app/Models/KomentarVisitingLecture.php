<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarVisitingLecture extends Model
{
    use HasFactory;

    protected $table = 'komentar_visiting_lectures';

    protected $fillable = [
        'visiting_lecture_id',
        'user_id',
        'komentar',
        'nama_lengkap',
        'foto_profile',
        'is_alasan_penolakan',
    ];

    protected $casts = [
        'is_alasan_penolakan' => 'boolean',
    ];

    public function visitingLecture()
    {
        return $this->belongsTo(VisitingLecture::class, 'visiting_lecture_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

