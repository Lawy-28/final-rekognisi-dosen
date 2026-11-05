<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FileVisitingLecture extends Model
{
    use HasFactory;

    protected $table = 'file_visiting_lectures';

    protected $fillable = [
        'visiting_lecture_id',
        'file_path',
        'nama_file',
        'tipe',
        'size',
    ];

    public function visitingLecture()
    {
        return $this->belongsTo(VisitingLecture::class, 'visiting_lecture_id');
    }
}

