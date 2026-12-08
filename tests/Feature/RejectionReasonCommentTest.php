<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\Hki;
use App\Models\KomentarAnggotaProfesi;
use App\Models\KomentarHki;
use App\Models\KomentarPenelitian;
use App\Models\KomentarPengabdian;
use App\Models\KomentarPenghargaan;
use App\Models\KomentarPublikasi;
use App\Models\KomentarRekognisi;
use App\Models\KomentarRekognisiLainnya;
use App\Models\KomentarSertifikasi;
use App\Models\KomentarVisitingLecture;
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RejectionReasonCommentTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $pjSameProdiUser;
    private User $pjOtherProdiUser;
    private User $dosenUser;
    private User $tendikUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.c01@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin YARSI',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjSameProdiUser = User::forceCreate([
            'email' => 'pj.ti@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjSameProdiUser->id,
            'nama_lengkap' => 'PJ Teknik Informatika',
            'nip' => '1111111101',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjOtherProdiUser = User::forceCreate([
            'email' => 'pj.psikologi@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjOtherProdiUser->id,
            'nama_lengkap' => 'PJ Psikologi',
            'nip' => '1111111102',
            'fakultas' => 'Fakultas Psikologi',
            'prodi' => 'Prodi Psikologi',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.c01@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Ahmad Sabiq, M.Kom.',
            'nip' => '1111111103',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.c01@example.test',
            'password' => Hash::make('password123'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Staf Tendik',
            'nip' => '1111111104',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    /**
     * Buat 10 record pengajuan berstatus Diajukan untuk seluruh jenis rekognisi.
     *
     * @return array<string, array<string, mixed>>
     */
    private function createAllTenSubmissions(): array
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker',
            'tahun' => 2026,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Diajukan',
        ]);

        $vl = VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture AI',
            'institusi_tujuan' => 'NTU',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Machine Learning',
            'tahun_kegiatan' => 2026,
            'status' => 'Diajukan',
        ]);

        $sertifikasi = Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'AWS Solutions Architect',
            'no_registrasi_pendidik' => 'REG-001',
            'no_sk' => 'SK-001',
            'tingkat_rekognisi' => 'Internasional',
            'tahun_sertifikasi' => 2026,
            'status' => 'Diajukan',
        ]);

        $anggota = AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'ACM',
            'jenis_organisasi' => 'Internasional',
            'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2025-2026',
            'instansi_profesi' => 'ACM Global',
            'status' => 'Diajukan',
        ]);

        $publikasi = Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Deep Learning in Healthcare',
            'tahun' => 2026,
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'Elsevier',
            'status' => 'Diajukan',
        ]);

        $hki = Hki::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Sistem Deteksi Dini',
            'jenis' => 'Hak Cipta',
            'hak_cipta' => 'Hak Cipta Program Komputer',
            'no_registrasi' => 'REG-HKI-01',
            'no_aplikasi' => 'APP-HKI-01',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        $penelitian = Penelitian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua',
            'judul' => 'Riset Keamanan Web',
            'tahun' => 2026,
            'besaran_dana' => 50000000,
            'sumber_dana' => 'Kemendikbud',
            'status' => 'Diajukan',
        ]);

        $pengabdian = Pengabdian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua',
            'tahun' => 2026,
            'besaran_dana' => 15000000,
            'sumber_dana' => 'Internal',
            'status' => 'Diajukan',
        ]);

        $penghargaan = Penghargaan::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_penghargaan' => 'Dosen Berprestasi',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'Universitas YARSI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        $lainnya = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Juri Olimpiade Nasional',
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemendikbud',
            'status' => 'Diajukan',
        ]);

        return [
            'rekognisi' => [
                'model' => $rekognisi,
                'update_url' => route('update.rekognisi'),
                'detail_url' => '/detail-rekognisi/' . $rekognisi->id,
                'add_komentar_url' => route('add.komentar.rekognisi'),
                'add_komentar_payload' => ['rekognisi_id' => (string) $rekognisi->id, 'isi_komentar' => 'Komentar biasa rekognisi'],
                'delete_komentar_prefix' => '/delete-komentar-rekognisi/',
                'komentar_model' => KomentarRekognisi::class,
                'fk' => 'rekognisi_id',
                'payload' => [
                    'id' => $rekognisi->id,
                    'bentuk_rekognisi' => $rekognisi->bentuk_rekognisi,
                    'tahun' => $rekognisi->tahun,
                    'tingkat' => $rekognisi->tingkat,
                    'penyelenggara' => $rekognisi->penyelenggara,
                    'status' => 'Ditolak',
                ],
            ],
            'visiting_lecture' => [
                'model' => $vl,
                'update_url' => route('update.visiting-lecture'),
                'detail_url' => '/detail-visiting-lecture/' . $vl->id,
                'add_komentar_url' => route('add.komentar.visiting-lecture'),
                'add_komentar_payload' => ['visiting_lecture_id' => $vl->id, 'isi_komentar' => 'Komentar biasa VL'],
                'delete_komentar_prefix' => '/delete-komentar-visiting-lecture/',
                'komentar_model' => KomentarVisitingLecture::class,
                'fk' => 'visiting_lecture_id',
                'payload' => [
                    'id' => $vl->id,
                    'judul_kegiatan' => $vl->judul_kegiatan,
                    'institusi_tujuan' => $vl->institusi_tujuan,
                    'tingkat_rekognisi' => $vl->tingkat_rekognisi,
                    'topik' => $vl->topik,
                    'tahun_kegiatan' => $vl->tahun_kegiatan,
                    'status' => 'Ditolak',
                ],
            ],
            'sertifikasi' => [
                'model' => $sertifikasi,
                'update_url' => route('update.sertifikasi'),
                'detail_url' => '/detail-sertifikasi/' . $sertifikasi->id,
                'add_komentar_url' => route('add.komentar.sertifikasi'),
                'add_komentar_payload' => ['sertifikasi_id' => $sertifikasi->id, 'isi_komentar' => 'Komentar biasa sertifikasi'],
                'delete_komentar_prefix' => '/delete-komentar-sertifikasi/',
                'komentar_model' => KomentarSertifikasi::class,
                'fk' => 'sertifikasi_id',
                'payload' => [
                    'id' => $sertifikasi->id,
                    'jenis_sertifikasi' => $sertifikasi->jenis_sertifikasi,
                    'no_registrasi_pendidik' => $sertifikasi->no_registrasi_pendidik,
                    'no_sk' => $sertifikasi->no_sk,
                    'tingkat_rekognisi' => $sertifikasi->tingkat_rekognisi,
                    'tahun_sertifikasi' => $sertifikasi->tahun_sertifikasi,
                    'status' => 'Ditolak',
                ],
            ],
            'anggota_profesi' => [
                'model' => $anggota,
                'update_url' => route('update.anggota-profesi'),
                'detail_url' => '/detail-anggota-profesi/' . $anggota->id,
                'add_komentar_url' => route('add.komentar.anggota-profesi'),
                'add_komentar_payload' => ['anggota_profesi_id' => $anggota->id, 'isi_komentar' => 'Komentar biasa anggota'],
                'delete_komentar_prefix' => '/delete-komentar-anggota-profesi/',
                'komentar_model' => KomentarAnggotaProfesi::class,
                'fk' => 'anggota_profesi_id',
                'payload' => [
                    'id' => $anggota->id,
                    'nama_organisasi' => $anggota->nama_organisasi,
                    'jenis_organisasi' => $anggota->jenis_organisasi,
                    'peran_jabatan' => $anggota->peran_jabatan,
                    'periode_keanggotaan' => $anggota->periode_keanggotaan,
                    'instansi_profesi' => $anggota->instansi_profesi,
                    'status' => 'Ditolak',
                ],
            ],
            'publikasi' => [
                'model' => $publikasi,
                'update_url' => route('update.publikasi'),
                'detail_url' => '/detail-publikasi/' . $publikasi->id,
                'add_komentar_url' => route('add.komentar.publikasi'),
                'add_komentar_payload' => ['publikasi_id' => (string) $publikasi->id, 'isi_komentar' => 'Komentar biasa publikasi'],
                'delete_komentar_prefix' => '/delete-komentar-publikasi/',
                'komentar_model' => KomentarPublikasi::class,
                'fk' => 'publikasi_id',
                'payload' => [
                    'id' => $publikasi->id,
                    'kontributor' => $publikasi->kontributor,
                    'judul' => $publikasi->judul,
                    'tahun' => $publikasi->tahun,
                    'jenis' => $publikasi->jenis,
                    'tingkat_rekognisi' => $publikasi->tingkat_rekognisi,
                    'penerbit' => $publikasi->penerbit,
                    'status' => 'Ditolak',
                ],
            ],
            'hki' => [
                'model' => $hki,
                'update_url' => route('update.hki'),
                'detail_url' => '/detail-hki/' . $hki->id,
                'add_komentar_url' => route('add.komentar.hki'),
                'add_komentar_payload' => ['hki_id' => (string) $hki->id, 'isi_komentar' => 'Komentar biasa HKI'],
                'delete_komentar_prefix' => '/delete-komentar-hki/',
                'komentar_model' => KomentarHki::class,
                'fk' => 'hki_id',
                'payload' => [
                    'id' => $hki->id,
                    'judul' => $hki->judul,
                    'jenis' => $hki->jenis,
                    'tahun' => $hki->tahun,
                    'status' => 'Ditolak',
                ],
            ],
            'penelitian' => [
                'model' => $penelitian,
                'update_url' => route('update.penelitian'),
                'detail_url' => '/detail-penelitian/' . $penelitian->id,
                'add_komentar_url' => route('add.komentar.penelitian'),
                'add_komentar_payload' => ['penelitian_id' => (string) $penelitian->id, 'isi_komentar' => 'Komentar biasa penelitian'],
                'delete_komentar_prefix' => '/delete-komentar-penelitian/',
                'komentar_model' => KomentarPenelitian::class,
                'fk' => 'penelitian_id',
                'payload' => [
                    'id' => $penelitian->id,
                    'jabatan' => $penelitian->jabatan,
                    'judul' => $penelitian->judul,
                    'tahun' => $penelitian->tahun,
                    'besaran_dana' => $penelitian->besaran_dana,
                    'sumber_dana' => $penelitian->sumber_dana,
                    'status' => 'Ditolak',
                ],
            ],
            'pengabdian' => [
                'model' => $pengabdian,
                'update_url' => route('update.pengabdian'),
                'detail_url' => '/detail-pengabdian/' . $pengabdian->id,
                'add_komentar_url' => route('add.komentar.pengabdian'),
                'add_komentar_payload' => ['pengabdian_id' => (string) $pengabdian->id, 'isi_komentar' => 'Komentar biasa pengabdian'],
                'delete_komentar_prefix' => '/delete-komentar-pengabdian/',
                'komentar_model' => KomentarPengabdian::class,
                'fk' => 'pengabdian_id',
                'payload' => [
                    'id' => $pengabdian->id,
                    'jabatan' => $pengabdian->jabatan,
                    'tahun' => $pengabdian->tahun,
                    'besaran_dana' => $pengabdian->besaran_dana,
                    'sumber_dana' => $pengabdian->sumber_dana,
                    'status' => 'Ditolak',
                ],
            ],
            'penghargaan' => [
                'model' => $penghargaan,
                'update_url' => route('update.penghargaan'),
                'detail_url' => '/detail-penghargaan/' . $penghargaan->id,
                'add_komentar_url' => route('add.komentar.penghargaan'),
                'add_komentar_payload' => ['penghargaan_id' => $penghargaan->id, 'isi_komentar' => 'Komentar biasa penghargaan'],
                'delete_komentar_prefix' => '/delete-komentar-penghargaan/',
                'komentar_model' => KomentarPenghargaan::class,
                'fk' => 'penghargaan_id',
                'payload' => [
                    'id' => $penghargaan->id,
                    'nama_penghargaan' => $penghargaan->nama_penghargaan,
                    'jenis_penghargaan' => $penghargaan->jenis_penghargaan,
                    'instansi_pemberi' => $penghargaan->instansi_pemberi,
                    'tingkat_penghargaan' => $penghargaan->tingkat_penghargaan,
                    'tahun' => $penghargaan->tahun,
                    'status' => 'Ditolak',
                ],
            ],
            'rekognisi_lainnya' => [
                'model' => $lainnya,
                'update_url' => '/rekognisi-lainnya/' . $lainnya->id . '/update',
                'detail_url' => '/rekognisi-lainnya/' . $lainnya->id,
                'add_komentar_url' => '/rekognisi-lainnya/' . $lainnya->id . '/komentar',
                'add_komentar_payload' => ['komentar' => 'Komentar biasa rekognisi lainnya'],
                'delete_komentar_prefix' => '/rekognisi-lainnya/komentar/',
                'delete_komentar_suffix' => '/hapus',
                'komentar_model' => KomentarRekognisiLainnya::class,
                'fk' => 'rekognisi_lainnya_id',
                'payload' => [
                    'judul_rekognisi' => $lainnya->judul_rekognisi,
                    'tahun_rekognisi' => $lainnya->tahun_rekognisi,
                    'tingkat_rekognisi' => $lainnya->tingkat_rekognisi,
                    'penyelenggara_rekognisi' => $lainnya->penyelenggara_rekognisi,
                    'status' => 'Ditolak',
                ],
            ],
        ];
    }

    /**
     * Verifikasi skrip pop-up konfirmasi penolakan & pesan validasi hadir di HTML seluruh 10 halaman detail.
     */
    public function test_popup_konfirmasi_penolakan_dan_validasi_tersedia_di_semua_10_detail_view(): void
    {
        $items = $this->createAllTenSubmissions();

        foreach ($items as $name => $cfg) {
            $res = $this->actingAs($this->adminUser)->get($cfg['detail_url']);
            $res->assertStatus(200);
            $res->assertSee('konfirmasiPenolakanRekognisi', false);
            $res->assertSee('Alasan penolakan wajib diisi.', false);
            $res->assertSee('alasan_penolakan', false);
        }
    }

    /**
     * Skenario 1: Menolak tanpa alasan atau hanya spasi gagal 422 pada seluruh 10 jenis rekognisi (Admin & PJ).
     */
    public function test_skenario_1_menolak_tanpa_alasan_atau_spasi_gagal_422_di_semua_modul(): void
    {
        $items = $this->createAllTenSubmissions();

        foreach ($items as $name => $cfg) {
            $this->actingAs($this->adminUser)
                ->postJson($cfg['update_url'], $cfg['payload'])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Alasan penolakan wajib diisi.');

            $this->actingAs($this->pjSameProdiUser)
                ->postJson($cfg['update_url'], array_merge($cfg['payload'], ['alasan_penolakan' => '     ']))
                ->assertStatus(422)
                ->assertJsonPath('message', 'Alasan penolakan wajib diisi.');

            $this->assertEquals('Diajukan', $cfg['model']->fresh()->status, "Status {$name} berubah padahal alasan kosong");
            $this->assertEquals(0, $cfg['komentar_model']::where($cfg['fk'], $cfg['model']->id)->count());
        }
    }

    /**
     * Skenario 2 & 3: Menolak dengan alasan valid menyimpan komentar, tampil di Detail Dosen, aman XSS, dan tetap tersimpan setelah login ulang.
     */
    public function test_skenario_2_dan_3_menolak_dengan_alasan_menyimpan_menampilkan_dan_persisten_setelah_login_ulang_di_semua_modul(): void
    {
        $items = $this->createAllTenSubmissions();

        foreach ($items as $name => $cfg) {
            $reason = "Bukti {$name} kurang jelas & perlu diperbaiki <script>alert(1)</script>";
            $actor = in_array($name, ['rekognisi', 'sertifikasi', 'publikasi', 'hki', 'penghargaan'], true)
                ? $this->pjSameProdiUser
                : $this->adminUser;
            $expectedActorName = ($actor->id === $this->pjSameProdiUser->id) ? 'PJ Teknik Informatika' : 'Admin YARSI';

            $this->actingAs($actor)
                ->postJson($cfg['update_url'], array_merge($cfg['payload'], ['alasan_penolakan' => $reason]))
                ->assertStatus(200);

            $this->assertEquals('Ditolak', $cfg['model']->fresh()->status);

            $comments = $cfg['komentar_model']::where($cfg['fk'], $cfg['model']->id)->get();
            $this->assertCount(1, $comments, "Komentar {$name} tidak boleh duplikat");
            $this->assertTrue((bool) $comments->first()->is_alasan_penolakan);
            $this->assertEquals($reason, $comments->first()->komentar);
            $this->assertEquals($expectedActorName, $comments->first()->nama_lengkap);
            $this->assertNotNull($comments->first()->created_at, "Timestamp {$name} wajib terisi");

            // Simulasi logout & login ulang sebagai Dosen pemilik
            Auth::logout();
            $detail = $this->actingAs($this->dosenUser)->get($cfg['detail_url']);
            $detail->assertStatus(200);
            $detail->assertSee('Ditolak');
            $detail->assertSee('Alasan Penolakan');
            $detail->assertSee($expectedActorName);
            $detail->assertSee(e($reason), false);
            $detail->assertDontSee('<script>alert(1)</script>', false);
        }
    }

    /**
     * Skenario 4: Komentar biasa tidak mengubah status & penghapusan komentar biasa tidak menghapus alasan penolakan di seluruh 10 modul.
     */
    public function test_skenario_4_komentar_biasa_dan_penghapusan_tidak_mengganggu_alasan_penolakan_di_semua_modul(): void
    {
        $items = $this->createAllTenSubmissions();

        foreach ($items as $name => $cfg) {
            // Tambah komentar biasa oleh Admin -> status tetap Diajukan
            $this->actingAs($this->adminUser)
                ->postJson($cfg['add_komentar_url'], $cfg['add_komentar_payload'])
                ->assertStatus(200);

            $this->assertEquals('Diajukan', $cfg['model']->fresh()->status, "Komentar biasa {$name} tidak boleh mengubah status");

            $normalComment = $cfg['komentar_model']::where($cfg['fk'], $cfg['model']->id)->first();
            $this->assertNotNull($normalComment);
            $this->assertFalse((bool) $normalComment->is_alasan_penolakan);

            // Tolak dengan alasan
            $this->actingAs($this->pjSameProdiUser)
                ->postJson($cfg['update_url'], array_merge($cfg['payload'], ['alasan_penolakan' => "Alasan sah {$name}"]))
                ->assertStatus(200);

            // Hapus komentar biasa -> alasan penolakan tetap ada
            $deleteUrl = $cfg['delete_komentar_prefix'] . $normalComment->id . ($cfg['delete_komentar_suffix'] ?? '');
            $this->actingAs($this->adminUser)->get($deleteUrl)->assertStatus(200);

            $remaining = $cfg['komentar_model']::where($cfg['fk'], $cfg['model']->id)->get();
            $this->assertCount(1, $remaining, "Alasan penolakan {$name} harus tetap ada setelah komentar biasa dihapus");
            $this->assertTrue((bool) $remaining->first()->is_alasan_penolakan);
            $this->assertEquals("Alasan sah {$name}", $remaining->first()->komentar);
        }
    }

    /**
     * Hak akses 4 role (Admin, PJ prodi sama/berbeda, Dosen, Tendik) pada seluruh 10 modul + perubahan role dinamis oleh Admin.
     */
    public function test_hak_akses_penolakan_seluruh_role_pada_10_modul_dan_setelah_perubahan_role(): void
    {
        $items = $this->createAllTenSubmissions();

        foreach ($items as $name => $cfg) {
            $payload = array_merge($cfg['payload'], ['alasan_penolakan' => "Coba tolak {$name}"]);

            // Dosen, Tendik, dan PJ prodi lain wajib ditolak 403
            $this->actingAs($this->dosenUser)->postJson($cfg['update_url'], $payload)->assertStatus(403);
            $this->actingAs($this->tendikUser)->postJson($cfg['update_url'], $payload)->assertStatus(403);
            $this->actingAs($this->pjOtherProdiUser)->postJson($cfg['update_url'], $payload)->assertStatus(403);

            $this->assertEquals('Diajukan', $cfg['model']->fresh()->status);
            $this->assertEquals(0, $cfg['komentar_model']::where($cfg['fk'], $cfg['model']->id)->count());
        }

        // Simulasikan Admin mengubah role pengguna dari tendik -> penanggung_jawab (prodi sama)
        $this->tendikUser->role = 'penanggung_jawab';
        $this->tendikUser->save();

        // Setelah menjadi PJ prodi sama, wajib tetap mengisi alasan (kosong -> 422, terisi -> 200)
        $this->actingAs($this->tendikUser->fresh())
            ->postJson($items['rekognisi']['update_url'], $items['rekognisi']['payload'])
            ->assertStatus(422);

        $this->actingAs($this->tendikUser->fresh())
            ->postJson($items['rekognisi']['update_url'], array_merge($items['rekognisi']['payload'], ['alasan_penolakan' => 'Alasan dari PJ baru']))
            ->assertStatus(200);

        $this->assertEquals('Ditolak', $items['rekognisi']['model']->fresh()->status);

        // Setelah Admin mengembalikan role ke dosen -> kembali ditolak 403
        $this->tendikUser->role = 'dosen';
        $this->tendikUser->save();

        $this->actingAs($this->tendikUser->fresh())
            ->postJson($items['hki']['update_url'], array_merge($items['hki']['payload'], ['alasan_penolakan' => 'Coba tolak setelah diturunkan']))
            ->assertStatus(403);
    }
}
