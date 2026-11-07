<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FilePenghargaan extends Model
{
    use HasFactory;

    protected $table = 'file_penghargaans';

    protected $fillable = [
        'penghargaan_id',
        'file_path',
        'nama_file',
        'tipe',
        'size',
    ];

    public function penghargaan()
    {
        return $this->belongsTo(Penghargaan::class, 'penghargaan_id');
    }
}
