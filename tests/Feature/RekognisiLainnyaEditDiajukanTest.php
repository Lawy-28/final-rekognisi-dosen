<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RekognisiLainnyaEditDiajukanTest extends TestCase
{
    use RefreshDatabase;

    private User $dosenUser;
    private User $otherDosenUser;
    private Dosen $dosen;
    private Dosen $otherDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosenUser = User::forceCreate([
            'email' => 'sabiq.edit@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Ahmad Sabiq, M.Kom.',
            'nip' => '198701010099',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->otherDosenUser = User::forceCreate([
            'email' => 'other.edit@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->otherDosen = Dosen::create([
            'user_id' => $this->otherDosenUser->id,
            'nama_lengkap' => 'Dosen Lain, M.Kom.',
            'nip' => '198701010098',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    public function test_dosen_dapat_edit_ubah_rekognisi_lainnya_diajukan_menjadi_draft_dan_ajukan_ulang(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Dewan Juri Olimpiade Sains Nasional Bidang Informatika Komputer',
            'penyelenggara_rekognisi' => 'Kemendikbudristek RI',
            'tahun_rekognisi' => 2023,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Diajukan',
        ]);

        Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'bentuk_rekognisi' => $rl->judul_rekognisi,
            'kategori' => 'Rekognisi Lainnya',
            'tahun' => 2023,
            'penyelenggara' => 'Kemendikbudristek RI',
            'tingkat' => 'Nasional',
            'status' => 'Diajukan',
        ]);

        // 1. Halaman detail memuat addEdit() yang mengaktifkan button:disabled (#btnUbah) dan tidak menampilkan Ajukan saat Diajukan
        $pageDiajukan = $this->actingAs($this->dosenUser)->get(route('rekognisi-lainnya.show', $rl->id));
        $pageDiajukan->assertStatus(200);
        $pageDiajukan->assertSee('input:disabled, textarea:disabled, select:disabled, button:disabled', false);
        $pageDiajukan->assertSee('Ubah Rekognisi');
        $pageDiajukan->assertDontSee("kirimUpdateRekognisiLainnya('{$rl->id}', 'Diajukan')", false);

        // 2. Dosen mengubah data & menekan Ubah Rekognisi -> tersimpan & status otomatis berubah menjadi Draft
        $updateRes = $this->actingAs($this->dosenUser)->postJson(route('rekognisi-lainnya.update', $rl->id), [
            'judul_rekognisi' => 'Dewan Juri Olimpiade Sains Nasional Bidang Informatika Komputer (Revisi)',
            'penyelenggara_rekognisi' => 'Kemendikbudristek RI',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Draft',
        ]);
        $updateRes->assertStatus(200);

        $rl->refresh();
        $this->assertSame('Dewan Juri Olimpiade Sains Nasional Bidang Informatika Komputer (Revisi)', $rl->judul_rekognisi);
        $this->assertSame(2024, (int) $rl->tahun_rekognisi);
        $this->assertSame('Draft', $rl->status);

        // Sinkronisasi ke tabel rekognisi tanpa duplikasi
        $this->assertSame(1, Rekognisi::where('kategori', 'Rekognisi Lainnya')->where('dosen_id', $this->dosen->id)->count());
        $this->assertDatabaseHas('rekognisi', [
            'dosen_id' => $this->dosen->id,
            'kategori' => 'Rekognisi Lainnya',
            'bentuk_rekognisi' => 'Dewan Juri Olimpiade Sains Nasional Bidang Informatika Komputer (Revisi)',
            'tahun' => 2024,
            'status' => 'Draft',
        ]);

        // 3. Setelah reload (status Draft), tombol Ajukan Rekognisi muncul kembali
        $pageDraft = $this->actingAs($this->dosenUser)->get(route('rekognisi-lainnya.show', $rl->id));
        $pageDraft->assertStatus(200);
        $pageDraft->assertSee("kirimUpdateRekognisiLainnya('{$rl->id}', 'Diajukan')", false);

        // 4. Dosen mengajukan ulang -> status kembali menjadi Diajukan
        $resubmitRes = $this->actingAs($this->dosenUser)->postJson(route('rekognisi-lainnya.update', $rl->id), [
            'judul_rekognisi' => $rl->judul_rekognisi,
            'penyelenggara_rekognisi' => $rl->penyelenggara_rekognisi,
            'tahun_rekognisi' => $rl->tahun_rekognisi,
            'tingkat_rekognisi' => $rl->tingkat_rekognisi,
            'status' => 'Diajukan',
        ]);
        $resubmitRes->assertStatus(200);
        $this->assertSame('Diajukan', $rl->fresh()->status);
    }

    public function test_jika_penyimpanan_gagal_atau_tanpa_hak_akses_data_dan_status_tetap_aman(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Judul Asli',
            'penyelenggara_rekognisi' => 'YARSI',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Diajukan',
        ]);

        // Validasi gagal (judul kosong) -> status tetap Diajukan dan data tidak berubah
        $invalidRes = $this->actingAs($this->dosenUser)->postJson(route('rekognisi-lainnya.update', $rl->id), [
            'judul_rekognisi' => '',
            'tahun_rekognisi' => 2025,
            'status' => 'Draft',
        ]);
        $invalidRes->assertStatus(422);
        $this->assertSame('Judul Asli', $rl->fresh()->judul_rekognisi);
        $this->assertSame('Diajukan', $rl->fresh()->status);

        // Dosen lain tidak memiliki hak akses (403) -> data dan status tetap aman
        $unauthRes = $this->actingAs($this->otherDosenUser)->postJson(route('rekognisi-lainnya.update', $rl->id), [
            'judul_rekognisi' => 'Diubah Orang Lain',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Draft',
        ]);
        $unauthRes->assertStatus(403);
        $this->assertSame('Judul Asli', $rl->fresh()->judul_rekognisi);
        $this->assertSame('Diajukan', $rl->fresh()->status);
    }
}
