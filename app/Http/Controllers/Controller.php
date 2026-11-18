<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function pesanValidasiBukti(): array
    {
        return [
            'file.file'      => 'Berkas bukti harus berupa file yang valid.',
            'file.max'       => 'Ukuran berkas bukti terlalu besar. Maksimal 5 MB.',
            'file.mimes'     => 'Format berkas bukti tidak didukung. Gunakan PDF, DOCX, PPT, XLSX, XLS, JPG, JPEG, atau PNG.',
            'file.uploaded'  => 'Berkas bukti gagal diunggah. Ukuran berkas melebihi batas yang diizinkan server.',
            'bukti.file'     => 'Berkas bukti harus berupa file yang valid.',
            'bukti.max'      => 'Ukuran berkas bukti terlalu besar. Maksimal 5 MB.',
            'bukti.mimes'    => 'Format berkas bukti tidak didukung. Gunakan PDF, DOCX, PPT, XLSX, XLS, JPG, JPEG, atau PNG.',
            'bukti.uploaded' => 'Berkas bukti gagal diunggah. Ukuran berkas melebihi batas yang diizinkan server.',
            'bukti_rekognisi.file'     => 'Bukti rekognisi harus berupa berkas yang valid.',
            'bukti_rekognisi.max'      => 'Ukuran berkas bukti terlalu besar. Maksimal ukuran berkas adalah 5 MB.',
            'bukti_rekognisi.mimes'    => 'Format berkas bukti tidak didukung. Gunakan format PDF, JPG, JPEG, atau PNG.',
            'bukti_rekognisi.uploaded' => 'Berkas bukti gagal diunggah. Silakan coba lagi dengan berkas yang lebih kecil.',
        ];
    }
}
