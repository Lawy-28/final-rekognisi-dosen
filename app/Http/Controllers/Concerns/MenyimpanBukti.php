<?php

namespace App\Http\Controllers\Concerns;

use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait MenyimpanBukti
{
    /**
     * Pesan validasi ramah pengguna untuk berkas bukti.
     */
    protected function pesanValidasiBukti(): array
    {
        $formatMsg = 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.';
        $sizeMsg = 'Ukuran file maksimal 5 MB.';

        return [
            'bukti.file'      => 'Bukti harus berupa berkas yang valid.',
            'bukti.max'       => $sizeMsg,
            'bukti.mimes'     => $formatMsg,
            'bukti.mimetypes' => $formatMsg,
            'bukti.uploaded'  => $sizeMsg,
            'file.file'       => 'Berkas bukti harus berupa file yang valid.',
            'file.max'        => $sizeMsg,
            'file.mimes'      => $formatMsg,
            'file.mimetypes'  => $formatMsg,
            'file.uploaded'   => $sizeMsg,
        ];
    }

    /**
     * Validasi field opsional "bukti" (PDF, JPG, JPEG, PNG, maks. 5 MB).
     */
    protected function validasiBukti(Request $request): void
    {
        $request->validate([
            'bukti' => 'nullable|file|mimes:pdf,jpg,jpeg,png|mimetypes:application/pdf,image/jpeg,image/png|max:5120',
        ], $this->pesanValidasiBukti());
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

    /**
     * Unduh berkas bukti secara aman dengan validasi keberadaan record (404)
     * dan otorisasi kepemilikan/kolaborator/Admin/Tendik/PJ (403 + audit log).
     *
     * @param  class-string  $modelFile
     * @param  class-string  $modelInduk
     * @param  class-string  $modelKolaborator
     */
    protected function downloadBuktiAman(
        $id,
        string $modelFile,
        string $modelInduk,
        string $kolomFk,
        string $modelKolaborator
    ) {
        $file = $modelFile::find($id);
        if (!$file) {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }

        $parent = $modelInduk::find($file->{$kolomFk});
        if (!$parent) {
            return response()->json(['error' => 'Data induk berkas tidak ditemukan.'], 404);
        }

        $auth = Auth::user();
        $kolaboratorIds = $modelKolaborator::where($kolomFk, $parent->id)
            ->where(function ($q) {
                $q->whereNull('claim_status')->orWhere('claim_status', '!=', 'rejected');
            })
            ->pluck('dosen_id')
            ->all();

        if (!$auth || !$auth->canAccessSubmission($parent->dosen_id, $kolaboratorIds)) {
            SecurityAuditService::logAccessDenied(request(), $auth, ['owner', 'collaborator', 'admin', 'tendik', 'penanggung_jawab_prodi']);
            return response()->json(['error' => 'Anda tidak memiliki izin untuk mengunduh berkas bukti ini.'], 403);
        }

        $filePath = !empty($file->file_path) ? public_path($file->file_path) : null;
        if (!$filePath || !is_file($filePath)) {
            return response()->json(['error' => 'File tidak ditemukan di server.'], 404);
        }

        return response()->download($filePath, $file->nama_file ?: basename($filePath));
    }

    /**
     * Hapus berkas bukti secara aman dengan validasi keberadaan record (404),
     * otorisasi ketat (403 + audit log), dan transaksi DB sebelum menghapus file fisik.
     *
     * @param  class-string  $modelFile
     * @param  class-string  $modelInduk
     * @param  class-string  $modelKolaborator
     */
    protected function hapusBuktiAman(
        $id,
        string $modelFile,
        string $modelInduk,
        string $kolomFk,
        string $modelKolaborator,
        string $successMessage = 'File berhasil dihapus.'
    ) {
        $file = $modelFile::find($id);
        if (!$file) {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }

        $parent = $modelInduk::find($file->{$kolomFk});
        if (!$parent) {
            return response()->json(['error' => 'Data induk berkas tidak ditemukan.'], 404);
        }

        $auth = Auth::user();
        $kolaboratorIds = $modelKolaborator::where($kolomFk, $parent->id)
            ->where(function ($q) {
                $q->whereNull('claim_status')->orWhere('claim_status', '!=', 'rejected');
            })
            ->pluck('dosen_id')
            ->all();

        if (!$auth || !$auth->canAccessSubmission($parent->dosen_id, $kolaboratorIds)) {
            SecurityAuditService::logAccessDenied(request(), $auth, ['owner', 'collaborator', 'admin', 'tendik', 'penanggung_jawab_prodi']);
            return response()->json(['error' => 'Anda tidak memiliki izin untuk menghapus berkas bukti ini.'], 403);
        }

        $filePath = !empty($file->file_path) ? public_path($file->file_path) : null;

        DB::beginTransaction();
        try {
            $file->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menghapus metadata berkas bukti: ' . $e->getMessage(), [
                'file_model' => $modelFile,
                'file_id' => $id,
            ]);
            return response()->json(['error' => 'Gagal menghapus file. Silakan coba lagi.'], 500);
        }

        if ($filePath && is_file($filePath)) {
            if (!@unlink($filePath)) {
                Log::warning('Metadata berkas bukti terhapus, namun gagal menghapus file fisik.', [
                    'file_model' => $modelFile,
                    'file_id' => $id,
                    'file_path' => $file->file_path,
                ]);
            }
        }

        return response()->json([
            'success' => $successMessage,
            'message' => $successMessage,
        ], 200);
    }
}
