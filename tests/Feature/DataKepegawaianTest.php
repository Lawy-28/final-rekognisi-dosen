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
        $user = User::forceCreate([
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
        $user = User::forceCreate([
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
        $this->assertContains('Foto', $headings[0]);
        $this->assertContains('NIK (KTP)', $headings[0]);
        $this->assertNotContains('NIP', $headings[0]);

        $mapped = $export->map($dosen1->fresh('dataKepegawaian'));
        $this->assertSame('Dr. Citra Pertama', $mapped[2]);
        $this->assertSame('3578012011830005', $mapped[5]); // NIK ditampilkan apa adanya
        $this->assertSame('081122334499', $mapped[6]);
        $this->assertSame('Asisten Ahli', $mapped[8]);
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

    public function test_tampilan_awal_kepegawaian_hanya_ringkasan_dan_label_tombol_dinamis_serta_custom_upload(): void
    {
        Storage::fake('local');
        [$user, $dosen] = $this->createDosenWithRole('ui.awal@yarsi.ac.id', 'Dr. UI Awal');

        // 1. Belum pernah mengisi data -> form popup tersembunyi (display: none), tombol 'Lengkapi Data Kepegawaian', custom upload aktif
        $resAwal = $this->actingAs($user)->get(route('kepegawaian.index'));
        $resAwal->assertStatus(200)
            ->assertSee('Data Kepegawaian Saya')
            ->assertSee('Lengkapi Data Kepegawaian')
            ->assertDontSee('Ubah Data Kepegawaian')
            ->assertSee('id="panelFormKepegawaian"', false)
            ->assertSee('style="display: none; position: fixed;', false)
            ->assertSee('id="buktiDropzoneSelf"', false)
            ->assertSee('class="sr-only"', false);

        // 2. Setelah menyimpan sebagian data -> form popup tetap tersembunyi di tampilan awal, tombol berubah menjadi 'Ubah Data Kepegawaian'
        $pdf = UploadedFile::fake()->create('dok_awal.pdf', 60, 'application/pdf');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), [
                'tempat_lahir' => 'Bandung',
                'bukti' => $pdf,
            ])
            ->assertStatus(200);

        $resSetelah = $this->actingAs($user)->get(route('kepegawaian.index'));
        $resSetelah->assertStatus(200)
            ->assertSee('Ubah Data Kepegawaian')
            ->assertSee('style="display: none; position: fixed;', false)
            ->assertSee('Bandung');
    }

    public function test_urutan_kategori_sidebar_navigasi_utama_rekognisi_kepegawaian_informasi_lainnya(): void
    {
        [$dosenUser] = $this->createDosenWithRole('sidebar.dosen@yarsi.ac.id', 'Dr. Sidebar');
        [$tendikUser] = $this->createDosenWithRole('sidebar.tendik@yarsi.ac.id', 'Tendik Sidebar', 'tendik');
        [$pjUser] = $this->createDosenWithRole('sidebar.pj@yarsi.ac.id', 'PJ Sidebar', 'penanggung_jawab');
        $admin = $this->createAdmin('sidebar.admin@yarsi.ac.id');

        foreach ([$dosenUser, $tendikUser, $pjUser, $admin] as $actor) {
            $html = $this->actingAs($actor)->get(route('home'))->assertStatus(200)->getContent();

            $asideStart = strpos($html, '<aside id="separator-sidebar"');
            $asideEnd = strpos($html, '</aside>', $asideStart ?: 0);
            $this->assertNotFalse($asideStart);
            $this->assertNotFalse($asideEnd);
            $sidebarHtml = substr($html, $asideStart, $asideEnd - $asideStart);

            $posUtama = strpos($sidebarHtml, 'Navigasi Utama');
            $posRekognisi = strpos($sidebarHtml, ">\n                            Rekognisi\n");
            if ($posRekognisi === false) {
                $posRekognisi = strpos($sidebarHtml, 'Rekognisi', $posUtama);
            }
            $posKepegawaian = strpos($sidebarHtml, 'Kepegawaian', $posUtama);
            $posInformasi = strpos($sidebarHtml, 'Informasi &amp; Lainnya', $posUtama);

            $this->assertNotFalse($posUtama);
            $this->assertNotFalse($posRekognisi);
            $this->assertNotFalse($posKepegawaian);
            $this->assertNotFalse($posInformasi);

            // Pastikan urutan tepat: Navigasi Utama < Rekognisi < Kepegawaian < Informasi & Lainnya
            $this->assertLessThan($posRekognisi, $posUtama);
            $this->assertLessThan($posKepegawaian, $posRekognisi);
            $this->assertLessThan($posInformasi, $posKepegawaian);

            // Pastikan menu Data Kepegawaian tidak muncul ganda di sidebar
            $this->assertSame(1, substr_count($sidebarHtml, 'title="Data Kepegawaian"'));
        }
    }

    public function test_keamanan_t01_r01_hapus_dosen_wajib_delete_dan_bersihkan_file_bukti(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin('admin.del@yarsi.ac.id');
        [$userTarget, $dosenTarget] = $this->createDosenWithRole('target.del@yarsi.ac.id', 'Dr. Target Hapus');
        [$userOther, $dosenOther] = $this->createDosenWithRole('other.keep@yarsi.ac.id', 'Dr. Tetap Ada');

        $pdfTarget = UploadedFile::fake()->create('target.pdf', 50, 'application/pdf');
        $pdfOther = UploadedFile::fake()->create('other.pdf', 50, 'application/pdf');

        $this->actingAs($userTarget)->postJson(route('kepegawaian.self.update'), ['bukti' => $pdfTarget])->assertStatus(200);
        $this->actingAs($userOther)->postJson(route('kepegawaian.self.update'), ['bukti' => $pdfOther])->assertStatus(200);

        $targetPath = $dosenTarget->fresh('dataKepegawaian')->dataKepegawaian->bukti_path;
        $otherPath = $dosenOther->fresh('dataKepegawaian')->dataKepegawaian->bukti_path;
        $this->assertTrue(Storage::disk('local')->exists($targetPath));
        $this->assertTrue(Storage::disk('local')->exists($otherPath));

        // T-01: GET /delete-dosen/{id} harus ditolak (405 Method Not Allowed)
        $this->actingAs($admin)->get('/delete-dosen/' . $userTarget->id)->assertStatus(405);

        // DELETE oleh non-admin ditolak 403
        $this->actingAs($userOther)->delete(route('delete.dosen', ['dosen_id' => $userTarget->id]))->assertStatus(403);

        // DELETE oleh Admin berhasil & R-01 menghapus file fisik milik target saja
        $this->actingAs($admin)->delete(route('delete.dosen', ['dosen_id' => $userTarget->id]))->assertStatus(200);

        $this->assertDatabaseMissing('dosen', ['id' => $dosenTarget->id]);
        $this->assertDatabaseMissing('users', ['id' => $userTarget->id]);
        $this->assertFalse(Storage::disk('local')->exists($targetPath));
        $this->assertTrue(Storage::disk('local')->exists($otherPath));
    }

    public function test_keamanan_s01_s02_s03_s04_r02_mime_excel_mass_assignment_role_dan_session_storage(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin('admin.sec@yarsi.ac.id');
        [$user, $dosen] = $this->createDosenWithRole('sec.dosen@yarsi.ac.id', 'Dr. Keamanan');

        // S-03: Mass assignment role via User::create dan $user->update harus diabaikan (tetap 'dosen')
        $massCreated = User::create([
            'email' => 'mass.assign@yarsi.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        $this->assertSame('dosen', $massCreated->fresh()->role);

        $massCreated->update(['role' => 'admin']);
        $this->assertSame('dosen', $massCreated->fresh()->role);

        // S-04: Admin mengirim role tidak valid ('admin' / 'super_admin') ke update-dosen -> 422
        $this->actingAs($admin)
            ->postJson(route('update.dosen'), [
                'id' => $dosen->id,
                'namaLengkap' => $dosen->nama_lengkap,
                'nip' => $dosen->nip,
                'fakultas' => $dosen->fakultas,
                'prodi' => $dosen->prodi,
                'nomerTelpon' => $dosen->no_telepon,
                'role' => 'admin',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
        $this->assertSame('dosen', $user->fresh()->role);

        // S-04: Non-admin mengirim role='admin' pada profil sendiri tidak boleh mengubah role
        $this->actingAs($user)
            ->postJson(route('update.dosen'), [
                'id' => $dosen->id,
                'namaLengkap' => $dosen->nama_lengkap,
                'fakultas' => $dosen->fakultas,
                'prodi' => $dosen->prodi,
                'nomerTelpon' => $dosen->no_telepon,
                'role' => 'admin',
            ])
            ->assertStatus(200);
        $this->assertSame('dosen', $user->fresh()->role);

        // S-01: Simpan bukti -> MIME dideteksi server-side & download mengembalikan X-Content-Type-Options: nosniff
        $pdf = UploadedFile::fake()->create('valid_sec.pdf', 80, 'application/pdf');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), [
                'tempat_lahir' => '=SUM(1+1)',
                'alamat_rumah' => '+cmd|"/C calc"!A0',
                'nik' => '3171011204870099',
                'no_telepon' => '081234567899',
                'nomor_serdos' => 'SRD-SEC-99',
                'jfa_jabatan' => '@Lektor',
                'keterangan' => '-Catatan berbahaya',
                'bukti' => $pdf,
            ])
            ->assertStatus(200);

        $downloadRes = $this->actingAs($user)->get(route('kepegawaian.bukti.download', $dosen->id));
        $downloadRes->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // S-02: Ekspor Excel aman dari formula injection tetapi NIK/No HP/Serdos tetap utuh
        $export = new DataKepegawaianExport();
        $mapped = $export->map($dosen->fresh('dataKepegawaian'));
        $this->assertStringStartsWith("'", $mapped[3]); // tempat_lahir =SUM(1+1)
        $this->assertStringStartsWith("'", $mapped[4]); // alamat_rumah +cmd...
        $this->assertSame('3171011204870099', $mapped[5]); // NIK tetap utuh
        $this->assertSame('081234567899', $mapped[6]); // No HP tetap utuh
        $this->assertSame('SRD-SEC-99', $mapped[7]); // Nomor Serdos tetap utuh
        $this->assertStringStartsWith("'", $mapped[8]); // jfa_jabatan @Lektor

        // R-02: Pastikan halaman admin kepegawaian tidak menyimpan nik di draft sessionStorage
        $adminHtml = $this->actingAs($admin)->get(route('kepegawaian.index'))->assertStatus(200)->getContent();
        $this->assertStringNotContainsString("nik: document.getElementById('admin_nik').value", $adminHtml);
        $this->assertStringNotContainsString("document.getElementById('admin_nik').value = v.nik", $adminHtml);
    }

    public function test_e01_e02_excel_formula_injection_semua_vektor_dan_tipe_sel_worksheet_aktual(): void
    {
        $payloads = [
            '=1+1',
            '+SUM(A1:A2)',
            '-1+2',
            '@SUM(A1:A2)',
            ' =1+1',
            "\t=1+1",
            "\r=1+1",
            "\n=1+1",
        ];

        $export = new DataKepegawaianExport();

        foreach ($payloads as $idx => $payload) {
            [, $dosen] = $this->createDosenWithRole("excel{$idx}@yarsi.ac.id", "Dr. Uji {$idx}", 'dosen', '081234567890');
            DataKepegawaian::create([
                'dosen_id' => $dosen->id,
                'tempat_lahir' => $payload,
                'alamat_rumah' => $payload,
                'nik' => '317101120487000' . $idx,
                'nomor_serdos' => $payload,
                'jfa_jabatan' => $payload,
                'keterangan' => $payload,
            ]);

            $mapped = $export->map($dosen->fresh('dataKepegawaian'));
            // formattedTempatTanggalLahir() melakukan trim() sebelum sanitizeExcelFormula()
            $this->assertSame("'" . trim($payload), $mapped[3], "tempat_lahir gagal disanitasi untuk vektor #{$idx}");
            $this->assertSame("'" . $payload, $mapped[4], "alamat_rumah gagal disanitasi untuk vektor #{$idx}");
            $this->assertSame('317101120487000' . $idx, $mapped[5], 'NIK harus tetap utuh');
            $this->assertSame('081234567890', $mapped[6], 'No HP harus tetap utuh');
            $this->assertSame("'" . $payload, $mapped[7], "nomor_serdos gagal disanitasi untuk vektor #{$idx}");
            $this->assertSame("'" . $payload, $mapped[8], "jfa_jabatan gagal disanitasi untuk vektor #{$idx}");
            $this->assertSame("'" . $payload, $mapped[10], "keterangan gagal disanitasi untuk vektor #{$idx}");
        }

        // Placeholder '-' tetap ditampilkan sebagai '-' (bukan "'-")
        [, $dosenKosong] = $this->createDosenWithRole('excel.kosong@yarsi.ac.id', 'Dr. Kosong', 'dosen', null);
        $mappedKosong = $export->map($dosenKosong->fresh('dataKepegawaian'));
        $this->assertSame('-', $mappedKosong[1]);
        $this->assertSame('-', $mappedKosong[3]);
        $this->assertSame('-', $mappedKosong[4]);
        $this->assertSame('-', $mappedKosong[7]);
        $this->assertSame('-', $mappedKosong[8]);
        $this->assertSame('-', $mappedKosong[10]);

        // Verifikasi tipe sel aktual pada worksheet PhpSpreadsheet adalah TYPE_STRING
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $freshExport = new DataKepegawaianExport();

        $rowIndex = 3;
        foreach ($freshExport->collection() as $dosenRow) {
            $mappedRow = $freshExport->map($dosenRow);
            foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'] as $colIdx => $col) {
                $cell = $sheet->getCell("{$col}{$rowIndex}");
                $freshExport->bindValue($cell, $mappedRow[$colIdx]);
            }

            foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'] as $col) {
                $cell = $sheet->getCell("{$col}{$rowIndex}");
                $this->assertSame(
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING,
                    $cell->getDataType(),
                    "Sel {$col}{$rowIndex} harus bertipe TYPE_STRING"
                );
            }
            $rowIndex++;
        }
        $this->assertGreaterThan(3, $rowIndex);
    }

    public function test_f01_f02_penghapusan_file_bukti_gagal_exception_dan_validasi_path_direktori(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin('admin.f01@yarsi.ac.id');

        // 1. Path tidak sesuai direktori dosen (mis. menunjuk direktori dosen lain) -> ditolak, tidak dihapus, Log::warning tercatat
        [$userA, $dosenA] = $this->createDosenWithRole('f02.a@yarsi.ac.id', 'Dr. Path Ilegal');
        [$userB, $dosenB] = $this->createDosenWithRole('f02.b@yarsi.ac.id', 'Dr. Pemilik Asli');

        $victimPath = "private/kepegawaian/dosen-{$dosenB->id}/rahasia_b.pdf";
        Storage::disk('local')->put($victimPath, 'PDF_CONTENT_B');

        DataKepegawaian::create([
            'dosen_id' => $dosenA->id,
            'bukti_path' => $victimPath,
            'bukti_nama_asli' => 'rahasia_b.pdf',
            'bukti_mime' => 'application/pdf',
            'bukti_size' => 13,
        ]);

        \Illuminate\Support\Facades\Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($dosenA, $victimPath) {
                return str_contains($message, 'path tidak sesuai direktori dosen')
                    && ($context['dosen_id'] ?? null) === $dosenA->id
                    && ($context['bukti_path'] ?? null) === $victimPath;
            });

        $this->actingAs($admin)
            ->delete(route('delete.dosen', ['dosen_id' => $userA->id]))
            ->assertStatus(200);

        $this->assertDatabaseMissing('dosen', ['id' => $dosenA->id]);
        $this->assertTrue(Storage::disk('local')->exists($victimPath));

        // 2. Storage::delete() melempar exception setelah DB::commit() -> DB tetap terhapus (200), tidak rollback, Log::warning tercatat
        [$userC, $dosenC] = $this->createDosenWithRole('f01.c@yarsi.ac.id', 'Dr. Storage Error');
        $validPathC = "private/kepegawaian/dosen-{$dosenC->id}/bukti_c.pdf";
        DataKepegawaian::create([
            'dosen_id' => $dosenC->id,
            'bukti_path' => $validPathC,
            'bukti_nama_asli' => 'bukti_c.pdf',
            'bukti_mime' => 'application/pdf',
            'bukti_size' => 100,
        ]);

        $mockDisk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $mockDisk->shouldReceive('exists')->once()->with($validPathC)->andReturn(true);
        $mockDisk->shouldReceive('delete')->once()->with($validPathC)->andThrow(new \RuntimeException('Disk read-only'));
        Storage::shouldReceive('disk')->once()->with('local')->andReturn($mockDisk);

        \Illuminate\Support\Facades\Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($dosenC, $validPathC) {
                return str_contains($message, 'Exception saat menghapus file fisik bukti kepegawaian')
                    && ($context['dosen_id'] ?? null) === $dosenC->id
                    && ($context['bukti_path'] ?? null) === $validPathC;
            });

        $this->actingAs($admin)
            ->delete(route('delete.dosen', ['dosen_id' => $userC->id]))
            ->assertStatus(200);

        $this->assertDatabaseMissing('dosen', ['id' => $dosenC->id]);
        $this->assertDatabaseMissing('users', ['id' => $userC->id]);

        // 3. Storage::delete() mengembalikan false -> DB tetap terhapus (200) dan Log::warning tercatat
        [$userD, $dosenD] = $this->createDosenWithRole('f01.d@yarsi.ac.id', 'Dr. Delete False');
        $validPathD = "private/kepegawaian/dosen-{$dosenD->id}/bukti_d.pdf";
        DataKepegawaian::create([
            'dosen_id' => $dosenD->id,
            'bukti_path' => $validPathD,
            'bukti_nama_asli' => 'bukti_d.pdf',
            'bukti_mime' => 'application/pdf',
            'bukti_size' => 100,
        ]);

        $mockDiskFalse = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $mockDiskFalse->shouldReceive('exists')->once()->with($validPathD)->andReturn(true);
        $mockDiskFalse->shouldReceive('delete')->once()->with($validPathD)->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('local')->andReturn($mockDiskFalse);

        \Illuminate\Support\Facades\Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($dosenD, $validPathD) {
                return str_contains($message, 'Gagal menghapus file fisik bukti kepegawaian')
                    && ($context['dosen_id'] ?? null) === $dosenD->id
                    && ($context['bukti_path'] ?? null) === $validPathD;
            });

        $this->actingAs($admin)
            ->delete(route('delete.dosen', ['dosen_id' => $userD->id]))
            ->assertStatus(200);

        $this->assertDatabaseMissing('dosen', ['id' => $dosenD->id]);
        $this->assertDatabaseMissing('users', ['id' => $userD->id]);
    }

    public function test_m01_user_factory_selaras_dengan_skema_tabel_users(): void
    {
        $defaultUser = User::factory()->create();
        $this->assertSame('dosen', $defaultUser->fresh()->role);
        $this->assertSame('local', $defaultUser->fresh()->auth_provider);
        $this->assertFalse((bool) $defaultUser->fresh()->can_access_super_admin);

        $adminUser = User::factory()->admin()->create();
        $this->assertSame('admin', $adminUser->fresh()->role);
        $this->assertFalse((bool) $adminUser->fresh()->can_access_super_admin);

        $tendikUser = User::factory()->tendik()->create();
        $this->assertSame('tendik', $tendikUser->fresh()->role);

        $pjUser = User::factory()->penanggungJawab()->create();
        $this->assertSame('penanggung_jawab', $pjUser->fresh()->role);

        $superAdminUser = User::factory()->superAdmin()->create();
        $this->assertSame('admin', $superAdminUser->fresh()->role);
        $this->assertTrue((bool) $superAdminUser->fresh()->can_access_super_admin);
    }

    public function test_date_picker_kalender_kotak_dan_standar_ikon_dropdown_chevron(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin('admin.dp@yarsi.ac.id');
        [$user, $dosen] = $this->createDosenWithRole('dp.dosen@yarsi.ac.id', 'Dr. Kalender');

        // 1. Halaman self menampilkan trigger kalender kotak + kompatibilitas input tanggal_lahir & jfa_tmt
        $selfHtml = $this->actingAs($user)->get(route('kepegawaian.index'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('data-dp-target="tanggal_lahir"', $selfHtml);
        $this->assertStringContainsString('data-dp-target="jfa_tmt"', $selfHtml);
        $this->assertStringContainsString('name="tanggal_lahir"', $selfHtml);
        $this->assertStringContainsString('name="jfa_tmt"', $selfHtml);
        $this->assertStringContainsString('data-dp-month-btn', $selfHtml);
        $this->assertStringContainsString('data-dp-year-btn', $selfHtml);
        $this->assertStringNotContainsString('id="tgl_lahir_bulan"', $selfHtml);

        // Standar ikon dropdown navbar (kanan -> bawah)
        $this->assertStringContainsString('nav-profile-chevron', $selfHtml);
        $this->assertStringContainsString('rotate(90deg)', $selfHtml);

        // 2. Halaman admin menampilkan trigger kalender kotak untuk modal edit
        $adminHtml = $this->actingAs($admin)->get(route('kepegawaian.index'))->assertStatus(200)->getContent();
        $this->assertStringContainsString('data-dp-target="admin_tanggal_lahir"', $adminHtml);
        $this->assertStringContainsString('data-dp-target="admin_jfa_tmt"', $adminHtml);
        $this->assertStringNotContainsString('id="admin_tgl_lahir_bulan"', $adminHtml);

        // 3. Validasi simpan tanggal valid, kosong, dan tolak tanggal tidak valid / masa depan
        $pdf = UploadedFile::fake()->create('dp_valid.pdf', 60, 'application/pdf');
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), [
                'tanggal_lahir' => '1986-09-21',
                'jfa_tmt' => '2022-03-01',
                'bukti' => $pdf,
            ])
            ->assertStatus(200);

        $saved = $dosen->fresh('dataKepegawaian')->dataKepegawaian;
        $this->assertSame('1986-09-21', $saved->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame('2022-03-01', $saved->jfa_tmt?->format('Y-m-d'));

        // Membuka kembali halaman edit menampilkan nilai tersimpan
        $this->actingAs($user)
            ->get(route('kepegawaian.index'))
            ->assertStatus(200)
            ->assertSee('value="1986-09-21"', false)
            ->assertSee('value="2022-03-01"', false);

        // Tanggal tidak valid / masa depan ditolak 422
        $this->actingAs($user)
            ->postJson(route('kepegawaian.self.update'), [
                'tanggal_lahir' => '2099-01-01',
                'jfa_tmt' => 'bukan-tanggal',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_lahir', 'jfa_tmt']);
    }

    public function test_pas_foto_khusus_kepegawaian_terpisah_dari_profil_privat_dan_tertanam_di_excel(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin('admin.foto@yarsi.ac.id');
        [$userA, $dosenA] = $this->createDosenWithRole('foto.a@yarsi.ac.id', 'Dr. Foto Kepegawaian');
        [$userB] = $this->createDosenWithRole('foto.b@yarsi.ac.id', 'Dr. Orang Lain');

        $dosenA->foto_profile = 'storage/images/profiles/avatar_asli.jpg';
        $dosenA->save();

        $pdf = UploadedFile::fake()->create('bukti_foto.pdf', 50, 'application/pdf');
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $foto = UploadedFile::fake()->createWithContent('pas_foto_3x4.png', $png1x1);

        $this->actingAs($userA)
            ->postJson(route('kepegawaian.self.update'), [
                'tempat_lahir' => 'Jakarta',
                'bukti' => $pdf,
                'foto_kepegawaian' => $foto,
            ])
            ->assertStatus(200);

        // Foto profil akun TIDAK boleh berubah (terpisah sepenuhnya)
        $this->assertSame('storage/images/profiles/avatar_asli.jpg', $dosenA->fresh()->foto_profile);

        $saved = $dosenA->fresh('dataKepegawaian')->dataKepegawaian;
        $this->assertTrue($saved->hasFoto());
        $this->assertTrue(Storage::disk('local')->exists($saved->foto_path));

        // Pemilik dan Admin boleh melihat foto kepegawaian, pengguna lain ditolak 403
        $this->actingAs($userA)->get(route('kepegawaian.foto.show', $dosenA->id))->assertStatus(200);
        $this->actingAs($admin)->get(route('kepegawaian.foto.show', $dosenA->id))->assertStatus(200);
        $this->actingAs($userB)->get(route('kepegawaian.foto.show', $dosenA->id))->assertStatus(403);

        // Ekspor Excel menanamkan Drawing pada anchor pra-sisipan B3 (otomatis tergeser tepat ke B6 setelah banner 3 baris)
        $export = new DataKepegawaianExport();
        $drawings = $export->drawings();
        $this->assertCount(1, $drawings);
        $this->assertSame('B3', $drawings[0]->getCoordinates());

        // Saat dosen dihapus oleh Admin, foto kepegawaian ikut terhapus dari disk privat
        $fotoPath = $saved->foto_path;
        $this->actingAs($admin)->delete(route('delete.dosen', ['dosen_id' => $userA->id]))->assertStatus(200);
        $this->assertFalse(Storage::disk('local')->exists($fotoPath));
    }

    public function test_hapus_dokumen_bukti_kepegawaian_hanya_pemilik_atau_admin(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin('admin.delbukti@yarsi.ac.id');
        [$userA, $dosenA] = $this->createDosenWithRole('delbukti.a@yarsi.ac.id', 'Dr. Hapus Bukti');
        [$userB] = $this->createDosenWithRole('delbukti.b@yarsi.ac.id', 'Dr. Bukan Pemilik');

        $pdf = UploadedFile::fake()->create('dok_hapus.pdf', 50, 'application/pdf');
        $this->actingAs($userA)->postJson(route('kepegawaian.self.update'), ['bukti' => $pdf])->assertStatus(200);

        $savedPath = $dosenA->fresh('dataKepegawaian')->dataKepegawaian->bukti_path;
        $this->assertTrue(Storage::disk('local')->exists($savedPath));

        // Pengguna lain ditolak 403 dan file tetap ada
        $this->actingAs($userB)->deleteJson(route('kepegawaian.bukti.delete', $dosenA->id))->assertStatus(403);
        $this->assertTrue(Storage::disk('local')->exists($savedPath));

        // Pemilik berhasil menghapus dokumen bukti (kolom dibersihkan & file fisik terhapus)
        $this->actingAs($userA)->deleteJson(route('kepegawaian.bukti.delete', $dosenA->id))->assertStatus(200);
        $this->assertNull($dosenA->fresh('dataKepegawaian')->dataKepegawaian->bukti_path);
        $this->assertFalse(Storage::disk('local')->exists($savedPath));

        // Upload lagi lalu Admin juga bisa menghapusnya
        $pdf2 = UploadedFile::fake()->create('dok_hapus_admin.pdf', 50, 'application/pdf');
        $this->actingAs($userA)->postJson(route('kepegawaian.self.update'), ['bukti' => $pdf2])->assertStatus(200);
        $savedPath2 = $dosenA->fresh('dataKepegawaian')->dataKepegawaian->bukti_path;
        $this->actingAs($admin)->deleteJson(route('kepegawaian.bukti.delete', $dosenA->id))->assertStatus(200);
        $this->assertNull($dosenA->fresh('dataKepegawaian')->dataKepegawaian->bukti_path);
        $this->assertFalse(Storage::disk('local')->exists($savedPath2));
    }
}
