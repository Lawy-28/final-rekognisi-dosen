<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FileSertifikasi extends Model
{
    use HasFactory;

    protected $table = 'file_sertifikasis';

    protected $fillable = [
        'sertifikasi_id',
        'file_path',
        'nama_file',
        'tipe',
        'size',
    ];

    public function sertifikasi()
    {
        return $this->belongsTo(Sertifikasi::class, 'sertifikasi_id');
    }
}
