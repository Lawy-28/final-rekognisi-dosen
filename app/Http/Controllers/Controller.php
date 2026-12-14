<?php

namespace App\Http\Controllers;

abstract class Controller
{
    use Concerns\MenanganiAlasanPenolakan;

    public const MIN_TAHUN_REKOGNISI = 2000;
    public const MAX_TAHUN_REKOGNISI = 2099;
    protected const RULE_TAHUN_REQUIRED = 'required|integer|digits:4|min:2000|max:2099';

    protected const RULE_FILE_BUKTI_OPTIONAL = 'nullable|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:5120';
    protected const RULE_FILE_BUKTI_REQUIRED = 'required|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:5120';

    /**
     * Validasi backend untuk periode_keanggotaan (format "YYYY" atau "YYYY - YYYY"):
     * - Tahun wajib 4 digit pada rentang 2000–2099.
     * - Tahun selesai tidak boleh lebih kecil dari tahun mulai.
     */
    protected function periodeKeanggotaanRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $raw = trim((string) $value);
            if ($raw === '') {
                $fail('Periode keanggotaan wajib diisi.');
                return;
            }

            if (preg_match('/^(\d+)\s*(?:-\s*(\d+))?$/', $raw, $m)) {
                $startRaw = $m[1];
                $endRaw = $m[2] ?? null;

                if (strlen($startRaw) !== 4) {
                    $fail('Tahun mulai harus berupa angka 4 digit (2000–2099).');
                    return;
                }

                $start = (int) $startRaw;
                if ($start < self::MIN_TAHUN_REKOGNISI || $start > self::MAX_TAHUN_REKOGNISI) {
                    $fail('Tahun mulai harus berada di antara 2000 hingga 2099.');
                    return;
                }

                if ($endRaw !== null) {
                    if (strlen($endRaw) !== 4) {
                        $fail('Tahun selesai harus berupa angka 4 digit (2000–2099).');
                        return;
                    }

                    $end = (int) $endRaw;
                    if ($end < self::MIN_TAHUN_REKOGNISI || $end > self::MAX_TAHUN_REKOGNISI) {
                        $fail('Tahun selesai harus berada di antara 2000 hingga 2099.');
                        return;
                    }

                    if ($end < $start) {
                        $fail('Tahun selesai tidak boleh lebih kecil dari tahun mulai.');
                        return;
                    }
                }

                return;
            }

            $fail('Format periode keanggotaan tidak valid. Gunakan tahun 4 digit (misal 2025 atau 2024 - 2026).');
        };
    }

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
