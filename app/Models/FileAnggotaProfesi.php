<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FileAnggotaProfesi extends Model
{
    use HasFactory;

    protected $table = 'file_anggota_profesis';

    protected $fillable = [
        'anggota_profesi_id',
        'file_path',
        'nama_file',
        'tipe',
        'size',
    ];

    public function anggotaProfesi()
    {
        return $this->belongsTo(AnggotaProfesi::class, 'anggota_profesi_id');
    }
}
