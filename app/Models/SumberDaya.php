<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SumberDaya extends Model
{
    use HasFactory;
    protected $table = 'sumber_daya';
    
    protected $fillable = [
        'rekognisi_id',
        'file_path',
        'nama_file',
        'tipe',
        'size',
    ];
}
