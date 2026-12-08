<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TingkatRekognisiValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dosenUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.tingkat@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Tingkat',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.tingkat.audit@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Audit Tingkat',
            'nip' => '1402028888',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'no_telepon' => '08123456789',
        ]);
    }

    public function test_all_6_categories_with_tingkat_reject_empty_null_and_invalid_values_on_create(): void
    {
        $categories = [
            'rekognisi' => [
                'route' => route('add.rekognisi'),
                'field' => 'tingkat',
                'base' => [
                    'bentuk_rekognisi' => 'Keynote Speaker',
                    'tahun' => 2025,
                    'penyelenggara' => 'IEEE',
                ],
                'valid' => 'Internasional',
            ],
            'publikasi' => [
                'route' => route('add.publikasi'),
                'field' => 'tingkat_rekognisi',
                'base' => [
                    'kontributor' => 'Penulis Utama',
                    'judul' => 'Jurnal Validasi Tingkat',
                    'jenis' => 'Jurnal Nasional',
                    'penerbit' => 'YARSI',
                    'tahun' => 2025,
                ],
                'valid' => 'Nasional',
            ],
            'sertifikasi' => [
                'route' => route('add.sertifikasi'),
                'field' => 'tingkat_rekognisi',
                'base' => [
                    'jenis_sertifikasi' => 'Serdos',
                    'no_registrasi_pendidik' => 'REG-2025-01',
                    'no_sk' => 'SK-2025-01',
                    'tahun_sertifikasi' => 2025,
                ],
                'valid' => 'Nasional',
            ],
            'rekognisi_lainnya' => [
                'route' => route('rekognisi-lainnya.store'),
                'field' => 'tingkat_rekognisi',
                'base' => [
                    'judul_rekognisi' => 'Juri Kompetisi AI',
                    'tahun_rekognisi' => 2025,
                    'penyelenggara_rekognisi' => 'APTIKOM',
                ],
                'valid' => 'Regional',
            ],
            'visiting_lecture' => [
                'route' => route('add.visiting-lecture'),
                'field' => 'tingkat_rekognisi',
                'base' => [
                    'judul_kegiatan' => 'Guest Lecture Cloud',
                    'institusi_tujuan' => 'NTU Singapore',
                    'topik' => 'Cloud Architecture',
                    'tahun_kegiatan' => 2025,
                ],
                'valid' => 'Internasional',
            ],
            'penghargaan' => [
                'route' => route('add.penghargaan'),
                'field' => 'tingkat_penghargaan',
                'base' => [
                    'nama_penghargaan' => 'Dosen Teladan',
                    'jenis_penghargaan' => 'Akademik',
                    'instansi_pemberi' => 'Kemdikbud',
                    'tahun' => 2025,
                ],
                'valid' => 'Wilayah',
            ],
        ];

        foreach ($categories as $name => $cfg) {
            // 1. Tanpa field tingkat -> ditolak 422
            $this->actingAs($this->dosenUser)
                ->postJson($cfg['route'], $cfg['base'])
                ->assertStatus(422)
                ->assertJsonValidationErrors($cfg['field']);

            // 2. Nilai null / kosong -> ditolak 422
            $this->actingAs($this->dosenUser)
                ->postJson($cfg['route'], array_merge($cfg['base'], [$cfg['field'] => null]))
                ->assertStatus(422)
                ->assertJsonValidationErrors($cfg['field']);

            // 3. Nilai di luar pilihan yang diizinkan -> ditolak 422
            $this->actingAs($this->dosenUser)
                ->postJson($cfg['route'], array_merge($cfg['base'], [$cfg['field'] => 'Tingkat Tidak Valid']))
                ->assertStatus(422)
                ->assertJsonValidationErrors($cfg['field']);

            // 4. Nilai valid -> berhasil 200
            $this->actingAs($this->dosenUser)
                ->postJson($cfg['route'], array_merge($cfg['base'], [$cfg['field'] => $cfg['valid']]))
                ->assertStatus(200);
        }
    }

    public function test_legacy_records_without_tingkat_remain_editable_while_rejecting_invalid_values(): void
    {
        // Legacy Rekognisi (tingkat = null)
        $legacyRek = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pembicara Lama',
            'tahun' => 2021,
            'penyelenggara' => 'YARSI',
            'tingkat' => '',
            'status' => 'Draft',
        ]);

        $this->actingAs($this->dosenUser)
            ->postJson(route('update.rekognisi'), [
                'id' => $legacyRek->id,
                'bentuk_rekognisi' => 'Pembicara Lama Revisi',
                'tahun' => 2021,
                'penyelenggara' => 'YARSI',
                'status' => 'Draft',
            ])
            ->assertStatus(200);
        $this->assertSame('Pembicara Lama Revisi', $legacyRek->fresh()->bentuk_rekognisi);

        // Legacy Rekognisi Lainnya (tingkat_rekognisi = null)
        $legacyRl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Juri Lama',
            'tahun_rekognisi' => 2021,
            'tingkat_rekognisi' => null,
            'penyelenggara_rekognisi' => 'YARSI',
            'status' => 'Draft',
        ]);

        $this->actingAs($this->dosenUser)
            ->postJson(route('rekognisi-lainnya.update', $legacyRl->id), [
                'judul_rekognisi' => 'Juri Lama Revisi',
                'tahun_rekognisi' => 2021,
                'penyelenggara_rekognisi' => 'YARSI',
                'status' => 'Draft',
            ])
            ->assertStatus(200);
        $this->assertSame('Juri Lama Revisi', $legacyRl->fresh()->judul_rekognisi);

        // Jika nilai invalid dikirim saat edit legacy -> tetap ditolak 422
        $this->actingAs($this->dosenUser)
            ->postJson(route('rekognisi-lainnya.update', $legacyRl->id), [
                'judul_rekognisi' => 'Juri Lama Revisi',
                'tahun_rekognisi' => 2021,
                'tingkat_rekognisi' => 'Asal-Asalan',
                'penyelenggara_rekognisi' => 'YARSI',
                'status' => 'Draft',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tingkat_rekognisi');

        // Legacy Publikasi & Sertifikasi tetap editable
        $legacyPub = Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis 1',
            'judul' => 'Publikasi Legacy',
            'jenis' => 'Jurnal Nasional',
            'penerbit' => 'YARSI',
            'tahun' => 2021,
            'tingkat_rekognisi' => null,
            'status' => 'Draft',
        ]);

        $this->actingAs($this->dosenUser)
            ->postJson(route('update.publikasi'), [
                'id' => $legacyPub->id,
                'kontributor' => 'Penulis 1',
                'judul' => 'Publikasi Legacy Revisi',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'YARSI',
                'tahun' => 2021,
                'status' => 'Draft',
            ])
            ->assertStatus(200);

        $legacySert = Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Serdos Lama',
            'no_registrasi_pendidik' => 'REG-OLD',
            'no_sk' => 'SK-OLD',
            'tingkat_rekognisi' => null,
            'tahun_sertifikasi' => 2021,
            'status' => 'Draft',
        ]);

        $this->actingAs($this->dosenUser)
            ->postJson(route('update.sertifikasi'), [
                'id' => $legacySert->id,
                'jenis_sertifikasi' => 'Serdos Lama Revisi',
                'no_registrasi_pendidik' => 'REG-OLD',
                'no_sk' => 'SK-OLD',
                'tahun_sertifikasi' => 2021,
                'status' => 'Draft',
            ])
            ->assertStatus(200);
    }

    public function test_category_without_tingkat_field_is_unaffected(): void
    {
        $this->actingAs($this->dosenUser)
            ->postJson(route('add.hki'), [
                'judul' => 'HKI Tanpa Tingkat',
                'jenis' => 'Hak Cipta',
                'tahun' => 2025,
            ])
            ->assertStatus(200);
    }
}
