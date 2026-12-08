<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use App\Models\VisitingLecture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutoFillNamaFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_9_detail_view_rekognisi_dosen_memiliki_pengisian_otomatis_nama_file_tanpa_ekstensi(): void
    {
        $views = [
            'resources/views/dashboard/rekognisi-dosen/detail-rekognisi.blade.php',
            'resources/views/dashboard/visiting-lecture-dosen/detail-visiting-lecture.blade.php',
            'resources/views/dashboard/sertifikasi-dosen/detail-sertifikasi.blade.php',
            'resources/views/dashboard/anggota-profesi-dosen/detail-anggota-profesi.blade.php',
            'resources/views/dashboard/publikasi-dosen/detail-publikasi.blade.php',
            'resources/views/dashboard/hki-dosen/detail-hki.blade.php',
            'resources/views/dashboard/penelitian-dosen/detail-penelitian.blade.php',
            'resources/views/dashboard/pengabdian-dosen/detail-pengabdian.blade.php',
            'resources/views/dashboard/penghargaan-dosen/detail-penghargaan.blade.php',
        ];

        foreach ($views as $relPath) {
            $content = file_get_contents(base_path($relPath));
            $this->assertNotFalse($content, "Gagal membaca {$relPath}");
            $this->assertStringContainsString("getElementById('namaFile')", $content, "{$relPath} harus mengakses #namaFile");
            $this->assertStringContainsString('.replace(/\\.[^/.]+$/, "")', $content, "{$relPath} harus mengisi nama file tanpa ekstensi");
            $this->assertStringContainsString("addEventListener('drop'", $content, "{$relPath} harus mendukung drag and drop");
        }
    }

    public function test_detail_visiting_lecture_merender_autofill_nama_file_dan_accept_ketat_untuk_seluruh_role(): void
    {
        $admin = User::forceCreate(['email' => 'admin.af@example.test', 'password' => Hash::make('pass123'), 'role' => 'admin', 'auth_provider' => 'local']);
        Admin::create(['user_id' => $admin->id, 'nama_lengkap' => 'Admin AF', 'foto_profile' => 'storage/images/profiles/profile.jpeg']);

        $dosenUser = User::forceCreate(['email' => 'dosen.af@example.test', 'password' => Hash::make('pass123'), 'role' => 'dosen', 'auth_provider' => 'local']);
        $dosen = Dosen::create([
            'user_id' => $dosenUser->id,
            'nama_lengkap' => 'Dosen AF',
            'nip' => '7770000001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $tendik = User::forceCreate(['email' => 'tendik.af@example.test', 'password' => Hash::make('pass123'), 'role' => 'tendik', 'auth_provider' => 'local']);
        Dosen::create([
            'user_id' => $tendik->id,
            'nama_lengkap' => 'Tendik AF',
            'nip' => '7770000002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $pj = User::forceCreate(['email' => 'pj.af@example.test', 'password' => Hash::make('pass123'), 'role' => 'penanggung_jawab', 'auth_provider' => 'local']);
        Dosen::create([
            'user_id' => $pj->id,
            'nama_lengkap' => 'PJ AF',
            'nip' => '7770000003',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $vl = VisitingLecture::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu AI',
            'institusi_tujuan' => 'NTU',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Machine Learning',
            'tahun_kegiatan' => 2026,
            'status' => 'Draft',
        ]);

        foreach ([$admin, $dosenUser, $tendik, $pj] as $user) {
            $resp = $this->actingAs($user)->get(route('detail.visiting-lecture', $vl->id));
            $resp->assertStatus(200);
            $html = $resp->getContent();

            $this->assertStringContainsString('id="namaFile"', $html);
            $this->assertStringContainsString('namaFileInput.value = file.name.replace(/\.[^/.]+$/, "");', $html);
            $this->assertStringContainsString('accept=".pdf,.jpg,.jpeg,.png"', $html);
            $this->assertStringNotContainsString('.docx,.ppt,.xlsx', $html);
        }
    }
}
