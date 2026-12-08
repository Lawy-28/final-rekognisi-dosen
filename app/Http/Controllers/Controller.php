<?php

namespace App\Http\Controllers;

abstract class Controller
{
    use Concerns\MenanganiAlasanPenolakan;

    protected const RULE_FILE_BUKTI_OPTIONAL = 'nullable|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:5120';
    protected const RULE_FILE_BUKTI_REQUIRED = 'required|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:5120';

    protected function pesanValidasiBukti(): array
    {
        $formatMsg = 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.';
        $sizeMsg = 'Ukuran file maksimal 5 MB.';

        return [
            'file.file'                 => 'Berkas bukti harus berupa file yang valid.',
            'file.max'                  => $sizeMsg,
            'file.mimes'                => $formatMsg,
            'file.mimetypes'            => $formatMsg,
            'file.uploaded'             => $sizeMsg,
            'bukti.file'                => 'Berkas bukti harus berupa file yang valid.',
            'bukti.max'                 => $sizeMsg,
            'bukti.mimes'               => $formatMsg,
            'bukti.mimetypes'           => $formatMsg,
            'bukti.uploaded'            => $sizeMsg,
            'bukti_rekognisi.file'      => 'Bukti rekognisi harus berupa berkas yang valid.',
            'bukti_rekognisi.max'       => $sizeMsg,
            'bukti_rekognisi.mimes'     => $formatMsg,
            'bukti_rekognisi.mimetypes' => $formatMsg,
            'bukti_rekognisi.uploaded'  => $sizeMsg,
            'bukti_kegiatan.file'       => 'Berkas bukti harus berupa file yang valid.',
            'bukti_kegiatan.max'        => $sizeMsg,
            'bukti_kegiatan.mimes'      => $formatMsg,
            'bukti_kegiatan.mimetypes'  => $formatMsg,
            'bukti_sertifikasi.file'    => 'Berkas bukti harus berupa file yang valid.',
            'bukti_sertifikasi.max'     => $sizeMsg,
            'bukti_sertifikasi.mimes'   => $formatMsg,
            'bukti_sertifikasi.mimetypes' => $formatMsg,
            'bukti_penghargaan.file'    => 'Berkas bukti harus berupa file yang valid.',
            'bukti_penghargaan.max'     => $sizeMsg,
            'bukti_penghargaan.mimes'   => $formatMsg,
            'bukti_penghargaan.mimetypes' => $formatMsg,
            'bukti_anggota_profesi.file' => 'Berkas bukti harus berupa file yang valid.',
            'bukti_anggota_profesi.max' => $sizeMsg,
            'bukti_anggota_profesi.mimes' => $formatMsg,
            'bukti_anggota_profesi.mimetypes' => $formatMsg,
        ];
    }
}
