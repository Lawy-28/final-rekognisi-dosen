<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\FileAnggotaProfesi;
use App\Models\FileHki;
use App\Models\FilePenelitian;
use App\Models\FilePengabdian;
use App\Models\FilePenghargaan;
use App\Models\FilePublikasi;
use App\Models\FileRekognisi;
use App\Models\FileSertifikasi;
use App\Models\FileVisitingLecture;
use App\Models\Hki;
use App\Models\KolaboratorAnggotaProfesi;
use App\Models\KolaboratorHki;
use App\Models\KolaboratorPenelitian;
use App\Models\KolaboratorPengabdian;
use App\Models\KolaboratorPenghargaan;
use App\Models\KolaboratorPublikasi;
use App\Models\KolaboratorRekognisi;
use App\Models\KolaboratorSertifikasi;
use App\Models\KolaboratorVisitingLecture;
use App\Models\Notifikasi;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\Penghargaan;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\User;
use App\Models\VisitingLecture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAuditHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $ownerUser;
    private Dosen $ownerDosen;
    private User $collabUser;
    private Dosen $collabDosen;
    private User $strangerUser;
    private Dosen $strangerDosen;

    /** @var array<int, string> */
    private array $tempPublicFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.sec@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Security',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->ownerUser = User::forceCreate([
            'email' => 'owner.sec@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->ownerDosen = Dosen::create([
            'user_id' => $this->ownerUser->id,
            'nama_lengkap' => 'Dr. Pemilik Bukti',
            'nip' => '198001010001',
            'fakultas' => 'FTI',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->collabUser = User::forceCreate([
            'email' => 'collab.sec@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->collabDosen = Dosen::create([
            'user_id' => $this->collabUser->id,
            'nama_lengkap' => 'Dr. Kolaborator Resmi',
            'nip' => '198001010002',
            'fakultas' => 'FTI',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->strangerUser = User::forceCreate([
            'email' => 'stranger.sec@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->strangerDosen = Dosen::create([
            'user_id' => $this->strangerUser->id,
            'nama_lengkap' => 'Dr. Pengguna Lain',
            'nip' => '198001010003',
            'fakultas' => 'FTI',
            'prodi' => 'Prodi Perpustakaan dan Sains Informasi',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempPublicFiles as $absPath) {
            if (is_file($absPath)) {
                @unlink($absPath);
            }
        }
        parent::tearDown();
    }

    private function createTempPublicPdf(string $suffix): string
    {
        $relDir = 'storage/file/test-sec-audit';
        $absDir = public_path($relDir);
        if (!is_dir($absDir)) {
            mkdir($absDir, 0777, true);
        }
        $fileName = 'bukti_' . $suffix . '_' . uniqid() . '.pdf';
        $absPath = $absDir . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($absPath, "%PDF-1.4\n% Test PDF {$suffix}\n%%EOF\n");
        $this->tempPublicFiles[] = $absPath;

        return $relDir . '/' . $fileName;
    }

    /**
     * BU-28 & BU-123: Otorisasi download/delete berkas bukti, null-check 404, dan GET -> DELETE 405
     * pada seluruh 9 modul legacy.
     */
    public function test_bu28_bu123_semua_9_modul_legacy_tutup_idor_null_deref_dan_paksa_http_delete(): void
    {
        $rek = Rekognisi::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote',
            'tahun' => 2025,
            'tingkat' => 'Nasional',
            'penyelenggara' => 'YARSI',
            'status' => 'Draft',
        ]);
        KolaboratorRekognisi::create(['rekognisi_id' => $rek->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fRek = FileRekognisi::create(['rekognisi_id' => $rek->id, 'file_path' => $this->createTempPublicPdf('rek'), 'nama_file' => 'rek.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $pub = Publikasi::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'kontributor' => 'Penulis 1',
            'judul' => 'Pub Sec',
            'jenis' => 'Jurnal',
            'tingkat_rekognisi' => 'Nasional',
            'penerbit' => 'YARSI',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorPublikasi::create(['publikasi_id' => $pub->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fPub = FilePublikasi::create(['publikasi_id' => $pub->id, 'file_path' => $this->createTempPublicPdf('pub'), 'nama_file' => 'pub.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $hki = Hki::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'hak_cipta' => 'Program Komputer',
            'judul' => 'HKI Sec',
            'jenis' => 'Hak Cipta',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorHki::create(['hki_id' => $hki->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fHki = FileHki::create(['hki_id' => $hki->id, 'file_path' => $this->createTempPublicPdf('hki'), 'nama_file' => 'hki.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $pen = Penelitian::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'judul' => 'Pen Sec',
            'jabatan' => 'Ketua',
            'besaran_dana' => '1000000',
            'sumber_dana' => 'Internal',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorPenelitian::create(['penelitian_id' => $pen->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fPen = FilePenelitian::create(['penelitian_id' => $pen->id, 'file_path' => $this->createTempPublicPdf('pen'), 'nama_file' => 'pen.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $peng = Pengabdian::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'judul' => 'Peng Sec',
            'jabatan' => 'Ketua',
            'besaran_dana' => '1000000',
            'sumber_dana' => 'Internal',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorPengabdian::create(['pengabdian_id' => $peng->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fPeng = FilePengabdian::create(['pengabdian_id' => $peng->id, 'file_path' => $this->createTempPublicPdf('peng'), 'nama_file' => 'peng.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $vl = VisitingLecture::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'judul_kegiatan' => 'VL Sec',
            'institusi_tujuan' => 'NTU',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'AI',
            'tahun_kegiatan' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fVl = FileVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'file_path' => $this->createTempPublicPdf('vl'), 'nama_file' => 'vl.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $ph = Penghargaan::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'nama_penghargaan' => 'PH Sec',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorPenghargaan::create(['penghargaan_id' => $ph->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fPh = FilePenghargaan::create(['penghargaan_id' => $ph->id, 'file_path' => $this->createTempPublicPdf('ph'), 'nama_file' => 'ph.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $sert = Sertifikasi::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'jenis_sertifikasi' => 'Serdos',
            'no_registrasi_pendidik' => 'REG-SEC-1',
            'no_sk' => 'SK-SEC-1',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2025,
            'status' => 'Draft',
        ]);
        KolaboratorSertifikasi::create(['sertifikasi_id' => $sert->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fSert = FileSertifikasi::create(['sertifikasi_id' => $sert->id, 'file_path' => $this->createTempPublicPdf('sert'), 'nama_file' => 'sert.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $ap = AnggotaProfesi::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'nama_organisasi' => 'APTIKOM',
            'jenis_organisasi' => 'Nasional',
            'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2025-2027',
            'instansi_profesi' => 'APTIKOM',
            'status' => 'Draft',
        ]);
        KolaboratorAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'dosen_id' => $this->collabDosen->id, 'claim_status' => 'claimed']);
        $fAp = FileAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'file_path' => $this->createTempPublicPdf('ap'), 'nama_file' => 'ap.pdf', 'tipe' => 'pdf', 'size' => 100]);

        $modules = [
            ['download' => 'download.file.rekognisi', 'delete' => 'delete.file.rekognisi', 'id' => $fRek->id],
            ['download' => 'download.file.publikasi', 'delete' => 'delete.file.publikasi', 'id' => $fPub->id],
            ['download' => 'download.file.hki', 'delete' => 'delete.file.hki', 'id' => $fHki->id],
            ['download' => 'download.file.penelitian', 'delete' => 'delete.file.penelitian', 'id' => $fPen->id],
            ['download' => 'download.file.pengabdian', 'delete' => 'delete.file.pengabdian', 'id' => $fPeng->id],
            ['download' => 'download.file.visiting-lecture', 'delete' => 'delete.file.visiting-lecture', 'id' => $fVl->id],
            ['download' => 'download.file.penghargaan', 'delete' => 'delete.file.penghargaan', 'id' => $fPh->id],
            ['download' => 'download.file.sertifikasi', 'delete' => 'delete.file.sertifikasi', 'id' => $fSert->id],
            ['download' => 'download.file.anggota-profesi', 'delete' => 'delete.file.anggota-profesi', 'id' => $fAp->id],
        ];

        foreach ($modules as $m) {
            // 1. Pemilik boleh unduh (200)
            $this->actingAs($this->ownerUser)->get(route($m['download'], $m['id']))->assertStatus(200);

            // 2. Kolaborator resmi (claimed) boleh unduh (200)
            $this->actingAs($this->collabUser)->get(route($m['download'], $m['id']))->assertStatus(200);

            // 3. Akun lain (non-pemilik, non-kolaborator) ditolak 403 saat unduh & hapus
            $this->actingAs($this->strangerUser)->get(route($m['download'], $m['id']))->assertStatus(403);
            $this->actingAs($this->strangerUser)->deleteJson(route($m['delete'], $m['id']))->assertStatus(403);

            // 4. ID file fiktif mengembalikan 404 (bukan 500 null dereference)
            $this->actingAs($this->ownerUser)->getJson(route($m['download'], 999999))->assertStatus(404);
            $this->actingAs($this->ownerUser)->deleteJson(route($m['delete'], 999999))->assertStatus(404);

            // 5. Request GET ke delete-file-* ditolak 405 Method Not Allowed
            $this->actingAs($this->ownerUser)->get(route($m['delete'], $m['id']))->assertStatus(405);

            // 6. Pemilik boleh menghapus file melalui DELETE (200)
            $this->actingAs($this->ownerUser)->deleteJson(route($m['delete'], $m['id']))->assertStatus(200);
        }
    }

    /**
     * BU-130: IDOR protection pada POST /read-notifikasi.
     */
    public function test_bu130_read_notifikasi_cegah_idor_dan_kembalikan_404_jika_tidak_ada(): void
    {
        $notifOwner = Notifikasi::create([
            'user_id' => $this->ownerUser->id,
            'nama_pengirim' => 'Admin',
            'profile_pengirim' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Pengajuan disetujui',
            'url' => 'detail-rekognisi/1',
            'status' => 'unread',
        ]);

        // ID tidak ada -> 404
        $this->actingAs($this->ownerUser)
            ->postJson('/read-notifikasi', ['id' => '999999'])
            ->assertStatus(404);

        // Akun lain mencoba membaca notifikasi milik owner -> 403 & status DB tetap unread
        $this->actingAs($this->strangerUser)
            ->postJson('/read-notifikasi', ['id' => (string) $notifOwner->id])
            ->assertStatus(403);

        $this->assertSame('unread', $notifOwner->fresh()->status);

        // Pemilik sendiri -> 200 & status DB berubah menjadi read
        $this->actingAs($this->ownerUser)
            ->postJson('/read-notifikasi', ['id' => (string) $notifOwner->id])
            ->assertStatus(200);

        $this->assertSame('read', $notifOwner->fresh()->status);
    }

    /**
     * BU-77: RekognisiLainnyaController::show() redirect 302 ke /home dengan flash error bila data tidak ada.
     */
    public function test_bu77_rekognisi_lainnya_show_redirect_302_ke_home_saat_data_sudah_dihapus(): void
    {
        $resp = $this->actingAs($this->ownerUser)->get(route('rekognisi-lainnya.show', 999999));
        $resp->assertStatus(302);
        $resp->assertRedirect('/home');
        $resp->assertSessionHas('error');
    }

    /**
     * BU-92: Hardening link_publikasi hanya mengizinkan skema http/https.
     */
    public function test_bu92_publikasi_menolak_link_javascript_dan_ftp_dengan_422(): void
    {
        foreach (['javascript:alert(1)', 'ftp://contoh.com/file.pdf'] as $badUrl) {
            $this->actingAs($this->ownerUser)
                ->postJson(route('add.publikasi'), [
                    'kontributor' => 'Penulis Utama',
                    'judul' => 'Uji URL Berbahaya',
                    'jenis' => 'Jurnal Nasional',
                    'tingkat_rekognisi' => 'Nasional',
                    'penerbit' => 'YARSI',
                    'tahun' => 2025,
                    'link_publikasi' => $badUrl,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['link_publikasi']);
        }

        // URL https valid tetap diterima (200)
        $this->actingAs($this->ownerUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis Utama',
                'judul' => 'Uji URL Valid',
                'jenis' => 'Jurnal Nasional',
                'tingkat_rekognisi' => 'Nasional',
                'penerbit' => 'YARSI',
                'tahun' => 2025,
                'link_publikasi' => 'https://doi.org/10.1000/xyz',
            ])
            ->assertStatus(200);
    }

    /**
     * P1 #4 & BUG-11: Rute hapus legacy menolak GET (405) & Visi/Misi mengembalikan 404 jika ID tidak ada.
     */
    public function test_p1_rute_hapus_legacy_menolak_get_405_dan_visi_misi_404_jika_tidak_ada(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'judul_rekognisi' => 'Uji Hapus DELETE',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'YARSI',
            'status' => 'Draft',
        ]);

        // GET ditolak 405 pada seluruh rute hapus legacy yang dimigrasi
        $this->actingAs($this->adminUser)->get('/delete-rekognisi/1')->assertStatus(405);
        $this->actingAs($this->adminUser)->get('/delete-sumber-daya/1')->assertStatus(405);
        $this->actingAs($this->adminUser)->get('/rekognisi-lainnya/' . $rl->id . '/hapus')->assertStatus(405);
        $this->actingAs($this->adminUser)->get('/delete-kolaborasi-rekognisi/1')->assertStatus(405);
        $this->actingAs($this->adminUser)->get('/delete-visi/1')->assertStatus(405);
        $this->actingAs($this->adminUser)->get('/delete-misi/1')->assertStatus(405);

        // DELETE berhasil untuk RekognisiLainnya (transaksional)
        $this->actingAs($this->adminUser)->deleteJson('/rekognisi-lainnya/' . $rl->id . '/hapus')->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi_lainnyas', ['id' => $rl->id]);

        // BUG-11: Visi & Misi ID tidak ada -> 404 (bukan 200)
        $this->actingAs($this->adminUser)->deleteJson('/delete-visi/999999')->assertStatus(404);
        $this->actingAs($this->adminUser)->deleteJson('/delete-misi/999999')->assertStatus(404);
    }
}
