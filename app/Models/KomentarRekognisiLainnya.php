<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarRekognisiLainnya extends Model
{
    use HasFactory;

    protected $table = 'komentar_rekognisi_lainnyas';

    protected $fillable = [
        'rekognisi_lainnya_id',
        'user_id',
        'komentar',
        'nama_lengkap',
        'foto_profile',
        'is_alasan_penolakan',
    ];

    protected $casts = [
        'is_alasan_penolakan' => 'boolean',
    ];

    public function rekognisiLainnya()
    {
        return $this->belongsTo(RekognisiLainnya::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

