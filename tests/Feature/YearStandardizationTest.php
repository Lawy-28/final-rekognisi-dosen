<?php

namespace Tests\Feature;

use App\Exports\PenelitianExport;
use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\Hki;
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
use Tests\TestCase;

class YearStandardizationTest extends TestCase
{
    use RefreshDatabase;

    private User $dosenUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosenUser = User::factory()->create([
            'email' => 'dosen.tahun@yarsi.ac.id',
        ]);
        $this->dosenUser->role = 'dosen';
        $this->dosenUser->save();

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Tahun Uji',
            'nip' => '198801012020011099',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);
    }

    public function test_penelitian_accepts_boundary_years_2000_2025_2030_2031_2099_and_rejects_invalid(): void
    {
        foreach ([2000, 2025, 2030, 2031, 2099] as $validYear) {
            $res = $this->actingAs($this->dosenUser)->postJson(route('add.penelitian'), [
                'jabatan' => 'Ketua',
                'judul' => 'Penelitian Tahun ' . $validYear,
                'tahun' => $validYear,
                'besaran_dana' => '10000000',
                'sumber_dana' => 'Internal YARSI',
            ]);
            $res->assertStatus(200);
            $this->assertDatabaseHas('penelitian', [
                'dosen_id' => $this->dosen->id,
                'judul' => 'Penelitian Tahun ' . $validYear,
                'tahun' => $validYear,
            ]);
        }

        foreach ([1999, 2100, 999, 202, 20250, 10000] as $invalidYear) {
            $res = $this->actingAs($this->dosenUser)->postJson(route('add.penelitian'), [
                'jabatan' => 'Ketua',
                'judul' => 'Penelitian Invalid ' . $invalidYear,
                'tahun' => $invalidYear,
                'besaran_dana' => '10000000',
                'sumber_dana' => 'Internal YARSI',
            ]);
            $res->assertStatus(422)->assertJsonValidationErrors(['tahun']);
        }
    }

    public function test_all_other_integer_year_categories_accept_2000_2031_2099_and_reject_1999_2100_and_non_4_digits(): void
    {
        $cases = [
            'rekognisi' => [
                'route' => 'add.rekognisi',
                'field' => 'tahun',
                'payload' => [
                    'bentuk_rekognisi' => 'Keynote Speaker',
                    'penyelenggara' => 'YARSI',
                    'tingkat' => 'Nasional',
                ],
            ],
            'rekognisi_lainnya' => [
                'route' => 'rekognisi-lainnya.store',
                'field' => 'tahun_rekognisi',
                'payload' => [
                    'judul_rekognisi' => 'Reviewer Jurnal',
                    'tingkat_rekognisi' => 'Nasional',
                    'penyelenggara_rekognisi' => 'YARSI',
                ],
            ],
            'visiting_lecture' => [
                'route' => 'add.visiting-lecture',
                'field' => 'tahun_kegiatan',
                'payload' => [
                    'judul_kegiatan' => 'Kuliah Tamu AI',
                    'institusi_tujuan' => 'UI',
                    'tingkat_rekognisi' => 'Nasional',
                    'topik' => 'Kecerdasan Buatan',
                ],
            ],
            'penghargaan' => [
                'route' => 'add.penghargaan',
                'field' => 'tahun',
                'payload' => [
                    'nama_penghargaan' => 'Dosen Berprestasi',
                    'jenis_penghargaan' => 'Akademik',
                    'instansi_pemberi' => 'Kemdikbud',
                    'tingkat_penghargaan' => 'Nasional',
                ],
            ],
            'sertifikasi' => [
                'route' => 'add.sertifikasi',
                'field' => 'tahun_sertifikasi',
                'payload' => [
                    'jenis_sertifikasi' => 'Serdos',
                    'no_registrasi_pendidik' => 'REG-001',
                    'no_sk' => 'SK-001',
                    'tingkat_rekognisi' => 'Nasional',
                ],
            ],
            'publikasi' => [
                'route' => 'add.publikasi',
                'field' => 'tahun',
                'payload' => [
                    'kontributor' => 'Penulis Pertama',
                    'judul' => 'Paper Standar Tahun',
                    'jenis' => 'Jurnal',
                    'tingkat_rekognisi' => 'Nasional',
                    'penerbit' => 'YARSI Press',
                ],
            ],
            'hki' => [
                'route' => 'add.hki',
                'field' => 'tahun',
                'payload' => [
                    'judul' => 'Hak Cipta Aplikasi',
                    'jenis' => 'Hak Cipta',
                    'hak_cipta' => 'YARSI',
                ],
            ],
            'pengabdian' => [
                'route' => 'add.pengabdian',
                'field' => 'tahun',
                'payload' => [
                    'jabatan' => 'Ketua',
                    'besaran_dana' => '5000000',
                    'sumber_dana' => 'Internal YARSI',
                ],
            ],
        ];

        foreach ($cases as $name => $cfg) {
            foreach ([2000, 2031, 2099] as $okYear) {
                $okRes = $this->actingAs($this->dosenUser)->postJson(
                    route($cfg['route']),
                    array_merge($cfg['payload'], [$cfg['field'] => $okYear])
                );
                $this->assertTrue(
                    in_array($okRes->getStatusCode(), [200, 201], true),
                    "Kategori {$name} harus menerima tahun {$okYear}, status aktual: {$okRes->getStatusCode()}"
                );
            }

            foreach ([1999, 2100, 202, 20250] as $badYear) {
                $badRes = $this->actingAs($this->dosenUser)->postJson(
                    route($cfg['route']),
                    array_merge($cfg['payload'], [$cfg['field'] => $badYear])
                );
                $badRes->assertStatus(422)->assertJsonValidationErrors([$cfg['field']]);
            }
        }
    }

    public function test_update_enforces_same_year_standard_and_allows_editing_legacy_data(): void
    {
        $penelitian = Penelitian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua',
            'judul' => 'Penelitian Lama 2021',
            'besaran_dana' => '10000000',
            'sumber_dana' => 'Internal YARSI',
            'tahun' => 2021,
            'status' => 'Draft',
        ]);

        // Edit data lama ke tahun 2035 berhasil
        $okUpdate = $this->actingAs($this->dosenUser)->postJson(route('update.penelitian'), [
            'id' => $penelitian->id,
            'jabatan' => 'Ketua',
            'judul' => 'Penelitian Lama Diedit',
            'besaran_dana' => '10000000',
            'sumber_dana' => 'Internal YARSI',
            'tahun' => 2035,
            'status' => 'Draft',
        ]);
        $okUpdate->assertStatus(200);
        $this->assertDatabaseHas('penelitian', ['id' => $penelitian->id, 'tahun' => 2035]);

        // Edit ke tahun di luar rentang (1999 / 2100 / <4 digit / >4 digit) ditolak
        foreach ([1999, 2100, 999, 20250] as $invalidYear) {
            $badUpdate = $this->actingAs($this->dosenUser)->postJson(route('update.penelitian'), [
                'id' => $penelitian->id,
                'jabatan' => 'Ketua',
                'judul' => 'Penelitian Invalid',
                'besaran_dana' => '10000000',
                'sumber_dana' => 'Internal YARSI',
                'tahun' => $invalidYear,
                'status' => 'Draft',
            ]);
            $badUpdate->assertStatus(422)->assertJsonValidationErrors(['tahun']);
        }

        // Export Excel tetap mempertahankan nilai tahun 2035
        $export = new PenelitianExport();
        $rows = $export->collection();
        $this->assertTrue($rows->contains(fn ($row) => (int) $row->tahun === 2035));
    }

    public function test_anggota_profesi_validates_start_end_year_and_rejects_end_before_start(): void
    {
        $base = [
            'nama_organisasi' => 'APTIKOM',
            'jenis_organisasi' => 'Profesi',
            'peran_jabatan' => 'Anggota',
            'instansi_profesi' => 'APTIKOM Pusat',
        ];

        // Valid: 2000 - 2099 dan 2031
        $this->actingAs($this->dosenUser)
            ->postJson(route('add.anggota-profesi'), array_merge($base, ['periode_keanggotaan' => '2000 - 2099']))
            ->assertStatus(200);

        $this->actingAs($this->dosenUser)
            ->postJson(route('add.anggota-profesi'), array_merge($base, ['periode_keanggotaan' => '2031']))
            ->assertStatus(200);

        // Invalid: tahun selesai < tahun mulai, < 2000, > 2099, < 4 digit, > 4 digit
        foreach (['2026 - 2025', '1999 - 2025', '2025 - 2100', '202 - 2025', '20250 - 2026'] as $badPeriode) {
            $this->actingAs($this->dosenUser)
                ->postJson(route('add.anggota-profesi'), array_merge($base, ['periode_keanggotaan' => $badPeriode]))
                ->assertStatus(422)
                ->assertJsonValidationErrors(['periode_keanggotaan']);
        }

        // Update juga menerapkan aturan yang sama
        $record = AnggotaProfesi::where('dosen_id', $this->dosen->id)->firstOrFail();
        $this->actingAs($this->dosenUser)
            ->postJson(route('update.anggota-profesi'), array_merge($base, [
                'id' => $record->id,
                'periode_keanggotaan' => '2030 - 2028',
                'status' => 'Draft',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['periode_keanggotaan']);
    }

    public function test_dashboard_and_landing_page_filters_and_keyword_search_support_years_after_2025_and_2030(): void
    {
        Penelitian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua',
            'judul' => 'Penelitian Masa Depan 2032',
            'besaran_dana' => '10000000',
            'sumber_dana' => 'Internal YARSI',
            'tahun' => 2032,
            'status' => 'Disetujui',
        ]);

        // 1. Halaman Dashboard menampilkan opsi tahun 2032 dan atribut HTML min=2000 max=2099
        $dashView = $this->actingAs($this->dosenUser)->get(route('penelitian.dosen'));
        $dashView->assertStatus(200)
            ->assertSee('min="2000" max="2099"', false)
            ->assertSee('<option value="2032">2032</option>', false);

        // 2. Filter Dashboard menemukan data tahun 2032
        $dashFilter = $this->actingAs($this->dosenUser)->getJson(route('search.penelitian', ['tahun' => 2032]));
        $dashFilter->assertStatus(200)
            ->assertJsonFragment(['judul' => 'Penelitian Masa Depan 2032', 'tahun' => 2032]);

        // 3. Pencarian keyword tahun 2032 menemukan data
        $dashKeyword = $this->actingAs($this->dosenUser)->getJson(route('search.penelitian', ['keyword' => '2032']));
        $dashKeyword->assertStatus(200)
            ->assertJsonFragment(['judul' => 'Penelitian Masa Depan 2032']);

        // 4. Halaman Landing Page menampilkan tab tahun 2032 (tidak berhenti di 2025)
        $landingView = $this->get(route('penelitian'));
        $landingView->assertStatus(200)
            ->assertSee('data-tahun="2032"', false);

        // 5. Filter Landing Page menemukan data tahun 2032
        $landingFilter = $this->getJson(route('search.daftar.penelitian', ['keyword' => '2032']));
        $landingFilter->assertStatus(200)
            ->assertJsonFragment(['judul' => 'Penelitian Masa Depan 2032']);
    }
}
