<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\Hki;
use App\Models\KolaboratorRekognisi;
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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommentDynamicRoleBadgeTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $asepUser;
    private Dosen $asepDosen;
    private User $irfanUser;
    private Dosen $irfanDosen;
    private User $abuUser;
    private Dosen $abuDosen;
    private User $bintangUser;
    private Dosen $bintangDosen;
    private User $tendikUser;
    private Dosen $tendikDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.rolebadge@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin FTI',
        ]);

        [$this->asepUser, $this->asepDosen] = $this->createDosenAccount('asep@yarsi.ac.id', 'Asep Saefudin, M.Kom.', '199001010001', 'dosen');
        [$this->irfanUser, $this->irfanDosen] = $this->createDosenAccount('irfan@yarsi.ac.id', 'Irfan Tarjianto', '199001010002', 'penanggung_jawab');
        [$this->abuUser, $this->abuDosen] = $this->createDosenAccount('abu@yarsi.ac.id', 'Abu Aqila Balawi', '199001010003', 'dosen');
        [$this->bintangUser, $this->bintangDosen] = $this->createDosenAccount('bintang@yarsi.ac.id', 'Muhamad Bintang Oktora', '199001010004', 'dosen');
        [$this->tendikUser, $this->tendikDosen] = $this->createDosenAccount('tendik@yarsi.ac.id', 'Siti Tendik', '199001010005', 'tendik');
    }

    private function createDosenAccount(string $email, string $nama, string $nip, string $role): array
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'auth_provider' => 'local',
        ]);

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        return [$user, $dosen];
    }

    public function test_seluruh_10_jenis_rekognisi_menampilkan_label_role_dinamis_dan_alasan_penolakan(): void
    {
        // 1. Rekognisi
        $rek = Rekognisi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker',
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);
        $this->actingAs($this->adminUser)->postJson(route('add.komentar.rekognisi'), [
            'rekognisi_id' => (string) $rek->id,
            'isi_komentar' => 'Komentar biasa Admin Rekognisi.',
        ])->assertStatus(200);
        $this->actingAs($this->irfanUser)->postJson(route('update.rekognisi'), [
            'id' => (string) $rek->id,
            'bentuk_rekognisi' => $rek->bentuk_rekognisi,
            'penyelenggara' => $rek->penyelenggara,
            'tingkat' => $rek->tingkat,
            'tahun' => (string) $rek->tahun,
            'status' => 'Ditolak',
            'alasan_penolakan' => 'Alasan penolakan PJ Rekognisi.',
        ])->assertStatus(200);
        $this->assertDatabaseHas('komentar_rekognisi', ['rekognisi_id' => $rek->id, 'user_id' => $this->adminUser->id, 'is_alasan_penolakan' => false]);
        $this->assertDatabaseHas('komentar_rekognisi', ['rekognisi_id' => $rek->id, 'user_id' => $this->irfanUser->id, 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.rekognisi', $rek->id))
            ->assertStatus(200)
            ->assertSee('title="Peran pengguna saat ini"', false)
            ->assertSee('Admin')
            ->assertSee('Penanggung Jawab')
            ->assertSee('Alasan Penolakan');

        // 2. Publikasi
        $pub = Publikasi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Jurnal Uji',
            'jenis' => 'Jurnal Nasional',
            'tingkat_rekognisi' => 'Nasional',
            'penerbit' => 'APTIKOM',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarPublikasi::create(['publikasi_id' => $pub->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar Pub', 'is_alasan_penolakan' => false]);
        KomentarPublikasi::create(['publikasi_id' => $pub->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak Pub', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.publikasi', $pub->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 3. HKI
        $hki = Hki::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'judul' => 'HKI Uji',
            'jenis' => 'Hak Cipta',
            'hak_cipta' => 'Program Komputer',
            'no_registrasi' => 'REG-01',
            'no_aplikasi' => 'APP-01',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarHki::create(['hki_id' => $hki->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar HKI', 'is_alasan_penolakan' => false]);
        KomentarHki::create(['hki_id' => $hki->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak HKI', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.hki', $hki->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 4. Penelitian
        $pen = Penelitian::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'jabatan' => 'Ketua',
            'judul' => 'Penelitian Uji',
            'besaran_dana' => 25000000,
            'sumber_dana' => 'Internal',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarPenelitian::create(['penelitian_id' => $pen->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar Pen', 'is_alasan_penolakan' => false]);
        KomentarPenelitian::create(['penelitian_id' => $pen->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak Pen', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.penelitian', $pen->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 5. Pengabdian
        $peng = Pengabdian::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'jabatan' => 'Ketua',
            'besaran_dana' => 15000000,
            'sumber_dana' => 'Internal',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarPengabdian::create(['pengabdian_id' => $peng->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar Peng', 'is_alasan_penolakan' => false]);
        KomentarPengabdian::create(['pengabdian_id' => $peng->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak Peng', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.pengabdian', $peng->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 6. Rekognisi Lainnya
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'judul_rekognisi' => 'Reviewer Sinta',
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'APTIKOM',
            'status' => 'Diajukan',
        ]);
        $this->actingAs($this->adminUser)->postJson(route('rekognisi-lainnya.komentar.add', $rl->id), [
            'komentar' => 'Komentar biasa Admin RL.',
        ])->assertStatus(200);
        KomentarRekognisiLainnya::create(['rekognisi_lainnya_id' => $rl->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak RL', 'is_alasan_penolakan' => true]);
        $this->assertDatabaseHas('komentar_rekognisi_lainnyas', ['rekognisi_lainnya_id' => $rl->id, 'user_id' => $this->adminUser->id]);
        $this->actingAs($this->asepUser)->get(route('rekognisi-lainnya.show', $rl->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 7. Visiting Lecture
        $vl = VisitingLecture::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture',
            'institusi_tujuan' => 'NTU',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'AI',
            'tahun_kegiatan' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar VL', 'is_alasan_penolakan' => false]);
        KomentarVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak VL', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.visiting-lecture', $vl->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 8. Penghargaan
        $ph = Penghargaan::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'nama_penghargaan' => 'Dosen Berprestasi',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'LLDIKTI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarPenghargaan::create(['penghargaan_id' => $ph->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar PH', 'is_alasan_penolakan' => false]);
        KomentarPenghargaan::create(['penghargaan_id' => $ph->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak PH', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.penghargaan', $ph->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 9. Sertifikasi
        $sr = Sertifikasi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'jenis_sertifikasi' => 'BNSP',
            'no_registrasi_pendidik' => 'REG-01',
            'no_sk' => 'SK-01',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2026,
            'status' => 'Diajukan',
        ]);
        KomentarSertifikasi::create(['sertifikasi_id' => $sr->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar SR', 'is_alasan_penolakan' => false]);
        KomentarSertifikasi::create(['sertifikasi_id' => $sr->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak SR', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.sertifikasi', $sr->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');

        // 10. Anggota Profesi
        $ap = AnggotaProfesi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'nama_organisasi' => 'APTIKOM',
            'jenis_organisasi' => 'Nasional',
            'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2025-2028',
            'instansi_profesi' => 'APTIKOM',
            'status' => 'Diajukan',
        ]);
        KomentarAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'user_id' => $this->adminUser->id, 'nama_lengkap' => 'Admin FTI', 'foto_profile' => '', 'komentar' => 'Komentar AP', 'is_alasan_penolakan' => false]);
        KomentarAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'user_id' => $this->irfanUser->id, 'nama_lengkap' => 'Irfan Tarjianto', 'foto_profile' => '', 'komentar' => 'Tolak AP', 'is_alasan_penolakan' => true]);
        $this->actingAs($this->asepUser)->get(route('detail.anggota-profesi', $ap->id))
            ->assertStatus(200)->assertSee('title="Peran pengguna saat ini"', false)->assertSee('Admin')->assertSee('Penanggung Jawab')->assertSee('Alasan Penolakan');
    }

    public function test_pergantian_penanggung_jawab_berulang_mengubah_label_komentar_secara_dinamis(): void
    {
        $rek = Rekognisi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Narasumber Nasional',
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        // Skenario 1: Irfan (Penanggung Jawab) menolak pengajuan Asep dengan alasan
        $this->actingAs($this->irfanUser)->postJson(route('update.rekognisi'), [
            'id' => (string) $rek->id,
            'bentuk_rekognisi' => $rek->bentuk_rekognisi,
            'penyelenggara' => $rek->penyelenggara,
            'tingkat' => $rek->tingkat,
            'tahun' => (string) $rek->tahun,
            'status' => 'Ditolak',
            'alasan_penolakan' => 'Bukti pendukung rekognisi belum lengkap.',
        ])->assertStatus(200);

        $this->actingAs($this->asepUser)->get(route('detail.rekognisi', $rek->id))
            ->assertStatus(200)
            ->assertSeeInOrder(['Irfan Tarjianto', 'Penanggung Jawab', 'Alasan Penolakan', 'Bukti pendukung rekognisi belum lengkap.']);

        // Skenario 2: Admin mengubah Irfan -> Dosen, dan Abu -> Penanggung Jawab melalui Detail Dosen
        $this->actingAs($this->adminUser)->postJson(route('update.dosen'), [
            'id' => $this->irfanDosen->id,
            'namaLengkap' => $this->irfanDosen->nama_lengkap,
            'fakultas' => $this->irfanDosen->fakultas,
            'prodi' => $this->irfanDosen->prodi,
            'role' => 'dosen',
        ])->assertStatus(200);

        $this->actingAs($this->adminUser)->postJson(route('update.dosen'), [
            'id' => $this->abuDosen->id,
            'namaLengkap' => $this->abuDosen->nama_lengkap,
            'fakultas' => $this->abuDosen->fakultas,
            'prodi' => $this->abuDosen->prodi,
            'role' => 'penanggung_jawab',
        ])->assertStatus(200);

        // Mantan PJ (Irfan) tidak boleh lagi menambahkan komentar sebagai PJ
        $this->actingAs($this->irfanUser->fresh())->postJson(route('add.komentar.rekognisi'), [
            'rekognisi_id' => (string) $rek->id,
            'isi_komentar' => 'Harusnya ditolak karena sudah menjadi Dosen.',
        ])->assertStatus(403);

        // Skenario 3: Abu (Penanggung Jawab baru) menambahkan komentar biasa
        $this->actingAs($this->abuUser->fresh())->postJson(route('add.komentar.rekognisi'), [
            'rekognisi_id' => (string) $rek->id,
            'isi_komentar' => 'Mohon lengkapi bukti pendukung rekognisi.',
        ])->assertStatus(200);

        // Label komentar lama Irfan otomatis berubah menjadi "Dosen" (Alasan Penolakan tetap ada!), Abu tampil "Penanggung Jawab"
        $this->actingAs($this->asepUser)->get(route('detail.rekognisi', $rek->id))
            ->assertStatus(200)
            ->assertSeeInOrder([
                'Irfan Tarjianto',
                'Dosen',
                'Alasan Penolakan',
                'Bukti pendukung rekognisi belum lengkap.',
                'Abu Aqila Balawi',
                'Penanggung Jawab',
                'Mohon lengkapi bukti pendukung rekognisi.',
            ]);

        // Skenario 4: Admin ganti Abu -> Dosen, Bintang -> Penanggung Jawab, lalu Irfan -> Tendik
        $this->abuUser->refresh()->forceFill(['role' => 'dosen'])->save();
        $this->bintangUser->refresh()->forceFill(['role' => 'penanggung_jawab'])->save();
        $this->irfanUser->refresh()->forceFill(['role' => 'tendik'])->save();

        $this->actingAs($this->bintangUser->fresh())->postJson(route('add.komentar.rekognisi'), [
            'rekognisi_id' => (string) $rek->id,
            'isi_komentar' => 'Silakan unggah sertifikat.',
        ])->assertStatus(200);

        $resS4 = $this->actingAs($this->asepUser)->get(route('detail.rekognisi', $rek->id));
        $resS4->assertStatus(200)
            ->assertViewHas('komentarRekognisi', function ($list) {
                $rolesByName = $list->mapWithKeys(fn ($k) => [$k->nama_lengkap => $k->user?->roleLabel()]);
                return ($rolesByName['Irfan Tarjianto'] ?? null) === 'Tendik'
                    && ($rolesByName['Abu Aqila Balawi'] ?? null) === 'Dosen'
                    && ($rolesByName['Muhamad Bintang Oktora'] ?? null) === 'Penanggung Jawab';
            })
            ->assertSee('Tendik')
            ->assertSee('Dosen')
            ->assertSee('Penanggung Jawab')
            ->assertSee('Alasan Penolakan');

        // Jika Irfan dikembalikan menjadi Penanggung Jawab -> komentar lamanya kembali berlabel Penanggung Jawab
        $this->irfanUser->forceFill(['role' => 'penanggung_jawab'])->save();
        $this->actingAs($this->asepUser)->get(route('detail.rekognisi', $rek->id))
            ->assertStatus(200)
            ->assertViewHas('komentarRekognisi', function ($list) {
                $irfanComment = $list->firstWhere('nama_lengkap', 'Irfan Tarjianto');
                return $irfanComment !== null
                    && $irfanComment->is_alasan_penolakan === true
                    && $irfanComment->user?->roleLabel() === 'Penanggung Jawab';
            });
    }

    public function test_nama_sama_perubahan_nama_user_dihapus_komentar_lama_dan_anti_manipulasi_user_id(): void
    {
        $rek = Rekognisi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Juri Kompetisi',
            'penyelenggara' => 'Kemdikbud',
            'tingkat' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        // 1. Dua akun berbeda dengan nama lengkap yang SAMA PERSIS (satu PJ, satu Dosen)
        [$kembarPjUser, $kembarPjDosen] = $this->createDosenAccount('kembar.pj@yarsi.ac.id', 'Ahmad Kembar', '199001010010', 'penanggung_jawab');
        [$kembarDosenUser, $kembarDosen] = $this->createDosenAccount('kembar.dosen@yarsi.ac.id', 'Ahmad Kembar', '199001010011', 'dosen');

        KomentarRekognisi::create([
            'rekognisi_id' => $rek->id,
            'user_id' => $kembarPjUser->id,
            'nama_lengkap' => 'Ahmad Kembar',
            'foto_profile' => '',
            'komentar' => 'Komentar dari Ahmad Kembar PJ.',
            'is_alasan_penolakan' => false,
        ]);
        KomentarRekognisi::create([
            'rekognisi_id' => $rek->id,
            'user_id' => $kembarDosenUser->id,
            'nama_lengkap' => 'Ahmad Kembar',
            'foto_profile' => '',
            'komentar' => 'Komentar dari Ahmad Kembar Dosen.',
            'is_alasan_penolakan' => false,
        ]);

        // 2. Perubahan nama pada profil tidak memutus hubungan user_id
        $kembarPjDosen->update(['nama_lengkap' => 'Dr. Ahmad Kembar, Ph.D.']);

        // 3. Komentar lama tanpa user_id (walaupun nama_lengkap persis 'Admin FTI') TIDAK boleh diberi badge tebakan
        $legacy = KomentarRekognisi::create([
            'rekognisi_id' => $rek->id,
            'user_id' => null,
            'nama_lengkap' => 'Admin FTI',
            'foto_profile' => '',
            'komentar' => 'Komentar lama sebelum migrasi user_id.',
            'is_alasan_penolakan' => false,
        ]);

        // 4. Pencegahan manipulasi user_id dari request frontend
        $this->actingAs($this->adminUser)->postJson(route('add.komentar.rekognisi'), [
            'rekognisi_id' => (string) $rek->id,
            'user_id' => $this->irfanUser->id, // upaya spoofing
            'isi_komentar' => 'Komentar anti spoofing.',
        ])->assertStatus(200);

        $this->assertDatabaseHas('komentar_rekognisi', [
            'komentar' => 'Komentar anti spoofing.',
            'user_id' => $this->adminUser->id, // harus tetap Auth::id()
        ]);

        // 5. Akun dihapus -> nullOnDelete menjaga komentar tetap utuh & halaman detail tidak error
        $kembarDosenUser->delete();
        $this->assertDatabaseHas('komentar_rekognisi', [
            'komentar' => 'Komentar dari Ahmad Kembar Dosen.',
            'user_id' => null,
        ]);

        $page = $this->actingAs($this->asepUser)->get(route('detail.rekognisi', $rek->id));
        $page->assertStatus(200)
            ->assertSee('Komentar dari Ahmad Kembar PJ.')
            ->assertSee('Komentar dari Ahmad Kembar Dosen.')
            ->assertSee('Komentar lama sebelum migrasi user_id.')
            ->assertSee('Komentar anti spoofing.');

        // Pastikan hanya 2 badge role yang dirender (kembarPjUser + adminUser), TIDAK untuk komentar lama & user terhapus
        $this->assertSame(2, substr_count($page->getContent(), 'title="Peran pengguna saat ini"'));
        $this->assertNull($legacy->fresh()->user_id);
    }

    public function test_hak_akses_kolaborator_dan_role_lain_tetap_terjaga(): void
    {
        $rek = Rekognisi::create([
            'dosen_id' => $this->asepDosen->id,
            'nama_dosen' => $this->asepDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Panelis Seminar',
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        KolaboratorRekognisi::create([
            'rekognisi_id' => $rek->id,
            'dosen_id' => $this->abuDosen->id,
        ]);

        KomentarRekognisi::create([
            'rekognisi_id' => $rek->id,
            'user_id' => $this->irfanUser->id,
            'nama_lengkap' => $this->irfanDosen->nama_lengkap,
            'foto_profile' => '',
            'komentar' => 'Komentar verifikasi PJ.',
            'is_alasan_penolakan' => false,
        ]);

        // Kolaborator (Abu, role dosen) dapat melihat komentar beserta badge Penanggung Jawab, tetapi tidak boleh menambahkan komentar
        $this->actingAs($this->abuUser)->get(route('detail.rekognisi', $rek->id))
            ->assertStatus(200)
            ->assertSee('Komentar verifikasi PJ.')
            ->assertSee('Penanggung Jawab');

        $this->actingAs($this->abuUser)->postJson(route('add.komentar.rekognisi'), [
            'rekognisi_id' => (string) $rek->id,
            'isi_komentar' => 'Kolaborator tidak boleh tambah komentar.',
        ])->assertStatus(403);

        // Tendik dapat melihat detail & badge sesuai hak aksesnya, tetapi tidak boleh tambah komentar
        $this->actingAs($this->tendikUser)->get(route('detail.rekognisi', $rek->id))
            ->assertStatus(200)
            ->assertSee('Komentar verifikasi PJ.')
            ->assertSee('Penanggung Jawab');
    }
}
