<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarPenelitian extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = 'komentar_penelitian';

    protected $fillable = [
        'penelitian_id',
        'komentar',
        'nama_lengkap',
        'foto_profile',
        'is_alasan_penolakan',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'is_alasan_penolakan' => 'boolean',
    ];

    public function penelitian()
    {
        return $this->belongsTo(Penelitian::class);
    }
}
