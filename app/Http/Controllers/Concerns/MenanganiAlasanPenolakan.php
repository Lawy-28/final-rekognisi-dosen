<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait MenanganiAlasanPenolakan
{
    /**
     * Validasi alasan penolakan wajib diisi saat status diubah menjadi Ditolak.
     *
     * @throws ValidationException
     */
    protected function validasiAlasanPenolakan(Request $request): string
    {
        $raw = $request->input('alasan_penolakan');
        $alasan = is_string($raw) ? trim($raw) : '';

        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => ['Alasan penolakan wajib diisi.'],
            ]);
        }

        return $alasan;
    }

    /**
     * Simpan komentar alasan penolakan ke tabel komentar modul terkait.
     */
    protected function simpanKomentarAlasanPenolakan(
        string $komentarModelClass,
        string $foreignKey,
        int|string $recordId,
        string $alasan,
        User $auth
    ): void {
        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap)
            ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile)
            ?? 'storage/images/profiles/profile.jpeg';

        $model = new $komentarModelClass();
        $model->{$foreignKey} = $recordId;
        $model->user_id = $auth->id;
        $model->nama_lengkap = $senderName;
        $model->foto_profile = $senderProfile;
        $model->komentar = $alasan;
        $model->is_alasan_penolakan = true;

        if (!$model->usesTimestamps()) {
            $now = now();
            $model->created_at = $now;
            $model->updated_at = $now;
        }

        $model->save();
    }
}
