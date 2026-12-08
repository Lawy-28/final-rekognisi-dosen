<?php

namespace Tests\Feature;

use App\Exports\DataKepegawaianExport;
use App\Models\Admin;
use App\Models\DataKepegawaian;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataKepegawaianTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin.kp@yarsi.ac.id'): User
    {
        $user = User::create([
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin Kepegawaian',
            'email' => $email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081111111111',
        ]);

        return $user;
    }

    private function createDosenWithRole(string $email, string $nama, string $role = 'dosen', ?string $noHp = '081234567890'): array
    {
        $user = User::create([
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'auth_provider' => 'local',
        ]);

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'no_telepon' => $noHp,
        ]);

        return [$user, $dosen];
    }

    public function test_dosen_hanya_melihat_data_kepegawaian_dirinya_sendiri_dan_tidak_melihat_dosen_lain(): void
    {
        [$userA, $dosenA] = $this->createDosenWithRole('dosen.a@yarsi.ac.id', 'Dr. Ahmad Satu');
        [$userB, $dosenB] = $this->createDosenWithRole('dosen.b@yarsi.ac.id', 'Dr. Budi Rahasia');

        DataKepegawaian::create([
            'dosen_id' => $dosenA->id,
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1985-05-15',
            'alamat_rumah' => 'Jl. Cempaka Putih No. 1',
            'nik' => '3171011505850001',
            'nomor_serdos' => 'SERDOS-A-001',
            'jfa_jabatan' => 'Lektor',
            'jfa_tmt' => '2021-01-01',
            'bukti_path' => 'private/kepegawaian/dosen-a/bukti.pdf',
            'bukti_nama_asli' => 'sk_jfa_ahmad.pdf',
            'bukti_mime' => 'application/pdf',
            'bukti_size' => 1024,
        ]);

        DataKepegawaian::create([
            'dosen_id' => $dosenB->id,
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1980-08-17',
            'alamat_rumah' => 'Jl. Rahasia Budi No. 99',
            'nik' => '3273011708809999',
            'nomor_serdos' => 'SERDOS-B-999',
            'jfa_jabatan' => 'Guru Besar',
            'jfa_tmt' => '2020-03-01',
            'bukti_path' => 'private/kepegawaian/dosen-b/bukti.pdf',
            'bukti_nama_asli' => 'sk_jfa_budi.pdf',
            'bukti_mime' => 'application/pdf',
            'bukti_size' => 2048,
        ]);

        $response = $this->actingAs($userA)->get(route('kepegawaian.index'));

        $response->assertStatus(200)
            ->assertSee('Data Kepegawaian Saya')
            ->assertSee('Dr. Ahmad Satu')
            ->assertSee('3171011505850001')
            ->assertSee('SERDOS-A-001')
            ->assertSee('sk_jfa_ahmad.pdf')
            ->assertDontSee('Dr. Budi Rahasia')
            ->assertDontSee('3273011708809999')
            ->assertDontSee('SERDOS-B-999');
    }

    public function test_pj_dan_tendik_bisa_kelola_data_sendiri_tetapi_ditolak_403_untuk_semua_endpoint_admin(): void
    {
        [$pjUser, $pjDosen] = $this->createDosenWithRole('pj@yarsi.ac.id', 'Dr. Penanggung Jawab', 'penanggung_jawab');
        [$tendikUser, $tendikDosen] = $this->createDosenWithRole('tendik@yarsi.ac.id', 'Bapak Tendik', 'tendik');
        [$otherUser, $otherDosen] = $this->createDosenWithRole('other@yarsi.ac.id', 'Dr. Dosen Lain');

        foreach ([$pjUser, $tendikUser] as $actor) {
            // Boleh buka halaman kepegawaian diri sendiri
            $this->actingAs($actor)
                ->get(route('kepegawaian.index'))
                ->assertStatus(200)
                ->assertSee('Data Kepegawaian Saya')
                ->assertDontSee('Dr. Dosen Lain');

            // Ditolak 403 di seluruh endpoint Admin
            $this->actingAs($actor)->get(route('kepegawaian.admin.search'))->assertStatus(403);
            $this->actingAs($actor)->get(route('kepegawaian.admin.show', $otherDosen->id))->assertStatus(403);
            $this->actingAs($actor)->post(route('kepegawaian.admin.update', $otherDosen->id), [])->assertStatus(403);
            $this->actingAs($actor)->get(route('kepegawaian.admin.export'))->assertStatus(403);

            // Ditolak 403 saat mencoba mengunduh bukti milik dosen lain
            $this->actingAs($actor)->get(route('kepegawaian.bukti.download', $otherDosen->id))->assertStatus(403);
        }
    }

    public function test_bukti_wajib_diunggah_dan_format_hanya_pdf_word_excel(): void
    {
        Storage::fake('local');
        [$user, $dosen] = $this->createDosenWithRole('wajib.bukti@yarsi.ac.id', 'Dr. Wajib Bukti');

        $payloadDasar = [
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1988-02-10',
            'alamat_rumah' => 'Jl. Sudirman No. 10',
            'nik' => '3171011002880002',
            'no_telepon' => '081299887766',
            'nomor_serdos' => 'SRD-2026-01',
            'jfa_jabatan' => 'Lektor Kepala Custom Bebas',
            'jfa_tmt' => '2022-06-01',
            'keterangan' => 'SK Pengangkatan JFA',
        ];

        // 1. Tanpa upload bukti -> wajib gagal 422 dengan error pada field bukti
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), $payloadDasar)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bukti']);

        // 2. Upload format tidak diizinkan (PNG/EXE/TXT) -> gagal 422
        $invalidFile = UploadedFile::fake()->create('foto.png', 50, 'image/png');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), array_merge($payloadDasar, ['bukti' => $invalidFile]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bukti']);

        // 3. Upload PDF valid -> berhasil, NIK terenkripsi di DB, no_telepon tersinkron
        $pdfFile = UploadedFile::fake()->create('sk_jfa.pdf', 120, 'application/pdf');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), array_merge($payloadDasar, ['bukti' => $pdfFile]))
            ->assertStatus(200);

        $saved = DataKepegawaian::where('dosen_id', $dosen->id)->firstOrFail();
        $this->assertSame('3171011002880002', $saved->nik);
        $this->assertSame('Lektor Kepala Custom Bebas', $saved->jfa_jabatan);
        $this->assertSame('sk_jfa.pdf', $saved->bukti_nama_asli);
        $this->assertTrue(Storage::disk('local')->exists($saved->bukti_path));

        // Pastikan nilai mentah di DB terenkripsi (bukan plaintext NIK)
        $rawNik = DB::table('data_kepegawaian')->where('id', $saved->id)->value('nik');
        $this->assertNotSame('3171011002880002', $rawNik);

        // Pastikan no_telepon tersinkron ke tabel dosen
        $this->assertSame('081299887766', $dosen->fresh()->no_telepon);

        // 4. Upload Word (.docx) dan Excel (.xlsx) untuk mengganti file juga berhasil
        $docxFile = UploadedFile::fake()->create('dokumen.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), array_merge($payloadDasar, ['bukti' => $docxFile]))
            ->assertStatus(200);
        $this->assertSame('dokumen.docx', $saved->fresh()->bukti_nama_asli);

        $xlsxFile = UploadedFile::fake()->create('rekap.xlsx', 100, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), array_merge($payloadDasar, ['bukti' => $xlsxFile]))
            ->assertStatus(200);
        $this->assertSame('rekap.xlsx', $saved->fresh()->bukti_nama_asli);

        // 5. Pemilik boleh mengunduh buktinya sendiri
        $this->actingAs($user)
            ->get(route('kepegawaian.bukti.download', $dosen->id))
            ->assertStatus(200);
    }

    public function test_admin_melihat_dan_mengedit_semua_dosen_terdaftar_serta_ekspor_excel_tanpa_nip(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        [, $dosen1] = $this->createDosenWithRole('d1@yarsi.ac.id', 'Dr. Citra Pertama', 'dosen', '081122334455');
        [, $dosen2] = $this->createDosenWithRole('d2@yarsi.ac.id', 'Dr. Dedi Kedua', 'penanggung_jawab', '082233445566');

        // Admin melihat semua dosen terdaftar meskipun belum mengisi kepegawaian
        $this->actingAs($admin)
            ->get(route('kepegawaian.index'))
            ->assertStatus(200)
            ->assertSee('Data Kepegawaian Dosen')
            ->assertSee('Dr. Citra Pertama')
            ->assertSee('Dr. Dedi Kedua');

        // Admin dapat mengedit data kepegawaian dosen manapun
        $pdf = UploadedFile::fake()->create('bukti_citra.pdf', 80, 'application/pdf');
        $this->actingAs($admin)
            ->postJson(route('kepegawaian.admin.update', $dosen1->id), [
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1983-11-20',
                'alamat_rumah' => 'Jl. Pemuda No. 5',
                'nik' => '3578012011830005',
                'no_telepon' => '081122334499',
                'nomor_serdos' => 'SERDOS-CITRA-88',
                'jfa_jabatan' => 'Asisten Ahli',
                'jfa_tmt' => '2023-01-15',
                'keterangan' => 'Sudah diverifikasi admin',
                'bukti' => $pdf,
            ])
            ->assertStatus(200);

        $this->assertSame('3578012011830005', $dosen1->fresh('dataKepegawaian')->dataKepegawaian->nik);

        // Admin bisa mengunduh bukti milik dosen
        $this->actingAs($admin)
            ->get(route('kepegawaian.bukti.download', $dosen1->id))
            ->assertStatus(200);

        // Admin bisa export Excel -> cek struktur kolom (NIK tampil, tanpa NIP)
        $this->actingAs($admin)
            ->get(route('kepegawaian.admin.export'))
            ->assertStatus(200);

        $export = new DataKepegawaianExport();
        $headings = $export->headings();
        $this->assertContains('NIK (KTP)', $headings[0]);
        $this->assertNotContains('NIP', $headings[0]);

        $mapped = $export->map($dosen1->fresh('dataKepegawaian'));
        $this->assertSame('Dr. Citra Pertama', $mapped[1]);
        $this->assertSame('3578012011830005', $mapped[4]); // NIK ditampilkan apa adanya
        $this->assertSame('081122334499', $mapped[5]);
        $this->assertSame('Asisten Ahli', $mapped[7]);
    }

    public function test_hanya_bukti_wajib_dan_status_menjadi_tidak_lengkap_jika_field_lain_belum_diisi(): void
    {
        Storage::fake('local');
        [$user, $dosen] = $this->createDosenWithRole('parsial@yarsi.ac.id', 'Dr. Parsial', 'dosen', null);

        // Simpan hanya dengan upload bukti (tanpa no_telepon, tanggal_lahir, dll) -> wajib berhasil!
        $pdf = UploadedFile::fake()->create('bukti_parsial.pdf', 50, 'application/pdf');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), [
                'tempat_lahir' => 'Jakarta',
                'bukti' => $pdf,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_complete', false);

        $saved = $dosen->fresh('dataKepegawaian')->dataKepegawaian;
        $this->assertFalse($saved->isComplete($dosen->fresh()));
        $this->assertContains('No Handphone', $saved->missingFields($dosen->fresh()));
        $this->assertContains('Tanggal Lahir', $saved->missingFields($dosen->fresh()));

        // Halaman self menampilkan badge 'Tidak Lengkap' beserta kolom yang belum diisi
        $this->actingAs($user)
            ->get(route('kepegawaian.index'))
            ->assertStatus(200)
            ->assertSee('Tidak Lengkap')
            ->assertSee('No Handphone')
            ->assertSee('Tanggal Lahir');

        // Setelah seluruh kolom dilengkapi -> status menjadi 'Lengkap'
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), [
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1987-04-12',
                'alamat_rumah' => 'Jl. Lengkap No. 7',
                'nik' => '3171011204870007',
                'no_telepon' => '081355667788',
                'nomor_serdos' => 'SERDOS-PARSIAL-07',
                'jfa_jabatan' => 'Lektor',
                'jfa_tmt' => '2022-01-01',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_complete', true);

        $this->actingAs($user)
            ->get(route('kepegawaian.index'))
            ->assertStatus(200)
            ->assertSee('Lengkap')
            ->assertDontSee('Belum diisi:');
    }
}
