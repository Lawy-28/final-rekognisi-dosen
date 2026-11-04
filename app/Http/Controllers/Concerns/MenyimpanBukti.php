<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait MenyimpanBukti
{
    /**
     * Validasi field opsional "bukti" (PDF/JPG/PNG, maks. 5 MB).
     */
    protected function validasiBukti(Request $request): void
    {
        $request->validate([
            'bukti' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
    }

    /**
     * Simpan file bukti (jika ada) dengan nama asli ke tabel file_* milik modul.
     * Dimasukkan ke subfolder unik agar nama yang sama tidak saling menimpa.
     *
     * @param  class-string  $modelFile  Model file, mis. FileHki::class
     * @param  string        $kolomFk    Foreign key, mis. 'hki_id'
     * @param  int           $idInduk    ID data induk yang baru dibuat
     * @param  string        $folder     Nama folder, mis. 'file-hki'
     */
    protected function simpanBukti(Request $request, string $modelFile, string $kolomFk, int $idInduk, string $folder): void
    {
        if (!$request->hasFile('bukti')) {
            return;
        }

        $file = $request->file('bukti');
        $nama = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $nama = preg_replace('/[^\w\-. ()]/u', '_', $nama);
        $mime = $file->getClientMimeType();
        $ukuran = $file->getSize();

        $subfolder = uniqid();
        $file->move(public_path("storage/file/{$folder}/{$subfolder}"), $nama);

        $modelFile::create([
            $kolomFk    => $idInduk,
            'file_path' => "storage/file/{$folder}/{$subfolder}/{$nama}",
            'nama_file' => $nama,
            'tipe'      => $mime === 'application/pdf' ? 'pdf' : 'gambar',
            'size'      => $ukuran,
        ]);
    }
}