<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KomentarPengabdian extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = 'komentar_pengabdian';

    protected $fillable = [
        'pengabdian_id',
        'user_id',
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

    public function pengabdian()
    {
        return $this->belongsTo(Pengabdian::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
