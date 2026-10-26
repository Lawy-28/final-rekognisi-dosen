<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FileRekognisi extends Model
{
    use HasFactory;
    protected $table = 'file_rekognisi';
    
    protected $fillable = [
        'rekognisi_id',
        'file_path',
        'nama_file',
        'tipe',
        'size',
    ];

    public function rekognisi()
    {
        return $this->belongsTo(Rekognisi::class);
    }
}
