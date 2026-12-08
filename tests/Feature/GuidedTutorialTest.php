<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GuidedTutorialTest extends TestCase
{
    use RefreshDatabase;

    protected function createDosenUser(string $email, string $nip, string $role = 'dosen'): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'auth_provider' => 'local',
        ]);

        Dosen::create([
            'user_id' => $user->id,
            'nip' => $nip,
            'nama_lengkap' => 'Dosen ' . $nip,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        return $user;
    }

    public function test_sumber_daya_renders_two_guide_choices_and_preserves_legacy_guide(): void
    {
        $dosen = $this->createDosenUser('dosen.tour@yarsi.ac.id', '199001010001');

        $response = $this->actingAs($dosen)->get(route('sumber.daya'));
        $response->assertStatus(200);

        // Modal pilihan baru dengan 2 opsi
        $response->assertSee('id="panduanChooserModal"', false);
        $response->assertSee('id="btnPilihInformasiPanduan"', false);
        $response->assertSee('id="btnPilihPanduanPengguna"', false);
        $response->assertSee('Informasi Panduan');
        $response->assertSee('Panduan Pengguna');

        // Daftar tutorial tahap 1-3: Panduan Pengisian Form Rekognisi
        $response->assertSee('Panduan Pengisian Form Rekognisi');
        $response->assertSee("mulaiTutorialInteraktif('pengisian-rekognisi')", false);

        // Panduan lama tetap utuh dan dapat dipanggil melalui pilihInformasiPanduan() -> openPanduanModal()
        $response->assertSee('id="panduanPenggunaModal"', false);
        $response->assertSee('openPanduanModal()', false);
        $response->assertSee('Selamat Datang di Web Rekognisi Dosen');
    }

    public function test_guided_tutorial_engine_and_targets_work_across_all_operational_roles(): void
    {
        $dosen = $this->createDosenUser('dosen.gt@yarsi.ac.id', '199001010002', 'dosen');
        $pj = $this->createDosenUser('pj.gt@yarsi.ac.id', '199001010003', 'penanggung_jawab');
        $tendik = User::forceCreate([
            'email' => 'tendik.gt@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        $admin = User::forceCreate([
            'email' => 'admin.gt@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $admin->id,
            'nama_lengkap' => 'Admin GT',
            'email' => 'admin.gt@yarsi.ac.id',
            'fakultas' => 'FTI',
            'prodi' => 'TI',
            'telepon' => '081234567890',
        ]);

        foreach ([$dosen, $pj, $tendik, $admin] as $user) {
            // 1. Halaman Hub Rekognisi Dosen
            $hub = $this->actingAs($user)->get(route('rekognisi.dosen.hub'));
            $hub->assertStatus(200);
            $hub->assertSee('window.GuidedTutorial', false);
            $hub->assertSee('rekognisi_guided_tutorial_v1', false);
            $hub->assertSee('id="dropdownBtn"', false);
            $hub->assertSee('data-tour="menu-jenis-rekognisi"', false);

            // 2. Halaman Rekognisi + target modal & form
            $rek = $this->actingAs($user)->get(route('rekognisi.dosen'));
            $rek->assertStatus(200);
            $rek->assertSee('data-tour="btn-tambah-rekognisi"', false);
            $rek->assertSee('id="bentuk"', false);
            $rek->assertSee('id="tahun"', false);
            $rek->assertSee('id="tingkat"', false);
            $rek->assertSee('id="penyelenggara"', false);
            $rek->assertSee('id="bukti_dropzone"', false);
            $rek->assertSee('data-tour="btn-simpan-rekognisi"', false);

            // Penjelasan Draft & halaman Detail serta penegasan read-only ada pada langkah akhir
            $rek->assertSee('sebagai Draft');
            $rek->assertSee('Ajukan Rekognisi');

            // Field #id_dosen hanya ada untuk admin & tendik
            if (in_array($user->role, ['admin', 'tendik'], true)) {
                $rek->assertSee('id="id_dosen"', false);
            } else {
                $rek->assertDontSee('id="id_dosen"', false);
            }
        }
    }

    public function test_super_admin_mode_remains_isolated_from_operational_guided_tutorial(): void
    {
        $superAdmin = new User();
        $superAdmin->email = 'sa.gt@yarsi.ac.id';
        $superAdmin->password = Hash::make('password');
        $superAdmin->role = 'admin';
        $superAdmin->auth_provider = 'local';
        $superAdmin->can_access_super_admin = true;
        $superAdmin->save();

        Admin::create([
            'user_id' => $superAdmin->id,
            'nama_lengkap' => 'Super Admin GT',
            'email' => 'sa.gt@yarsi.ac.id',
            'fakultas' => 'FTI',
            'prodi' => 'TI',
            'telepon' => '081234567891',
        ]);

        $saDashboard = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $saDashboard->assertStatus(200);
        $saDashboard->assertDontSee('window.GuidedTutorial', false);
    }

    public function test_extended_tutorial_targets_exist_on_rekognisi_list_and_detail_without_auto_submitting(): void
    {
        $dosenUser = $this->createDosenUser('dosen.detail.gt@yarsi.ac.id', '199001010010', 'dosen');
        $dosen = $dosenUser->dosen;

        $draft = Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker Tour',
            'tahun' => 2025,
            'tingkat' => 'Nasional',
            'penyelenggara' => 'Universitas YARSI',
            'status' => 'Draft',
        ]);

        $submitted = Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Reviewer Jurnal Tour',
            'tahun' => 2025,
            'tingkat' => 'Internasional',
            'penyelenggara' => 'IEEE',
            'status' => 'Diajukan',
        ]);

        // 1. Halaman daftar Rekognisi menandai baris Draft & tombol mata
        $list = $this->actingAs($dosenUser)->get(route('rekognisi.dosen'));
        $list->assertStatus(200);
        $list->assertSee('data-tour-status="Draft"', false);
        $list->assertSee('data-tour="btn-lihat-rekognisi"', false);

        // 2. Halaman Detail Rekognisi berstatus Draft memuat semua target highlight & tombol Ajukan
        $detailDraft = $this->actingAs($dosenUser)->get(route('detail.rekognisi', ['rekognisi_id' => $draft->id]));
        $detailDraft->assertStatus(200);
        $detailDraft->assertSee('data-tour="detail-status-rekognisi"', false);
        $detailDraft->assertSee('data-detail-status="Draft"', false);
        $detailDraft->assertSee('data-tour="detail-info-rekognisi"', false);
        $detailDraft->assertSee('data-tour="detail-bukti-rekognisi"', false);
        $detailDraft->assertSee('data-tour="btn-ajukan-rekognisi"', false);
        $detailDraft->assertSee("onclick=\"ajukanRekognisi('{$draft->id}')\"", false);

        // 3. Halaman Detail berstatus Diajukan menandai status aktual & menyembunyikan tombol Ajukan
        $detailSubmitted = $this->actingAs($dosenUser)->get(route('detail.rekognisi', ['rekognisi_id' => $submitted->id]));
        $detailSubmitted->assertStatus(200);
        $detailSubmitted->assertSee('data-detail-status="Diajukan"', false);
        $detailSubmitted->assertDontSee("onclick=\"ajukanRekognisi('{$submitted->id}')\"", false);

        // 4. Pastikan status Draft tidak berubah secara otomatis hanya karena memuat tutorial
        $this->assertSame('Draft', $draft->fresh()->status);

        // 5. Pastikan file engine tutorial tidak pernah memanggil fungsi simpan/pengajuan secara otomatis
        //    dan tidak lagi menampilkan tombol X (#gt-close-btn) sementara tombol Lewati & navigasi tetap tersedia
        $engineSource = file_get_contents(resource_path('views/components/guided-tutorial.blade.php'));
        $this->assertStringNotContainsString('ajukanRekognisi(', $engineSource);
        $this->assertStringNotContainsString('addRekognisi(', $engineSource);
        $this->assertStringNotContainsString('/update-rekognisi', $engineSource);
        $this->assertStringNotContainsString('/add-rekognisi', $engineSource);
        $this->assertStringNotContainsString('gt-close-btn', $engineSource);
        $this->assertStringContainsString('id="gt-skip-btn"', $engineSource);
        $this->assertStringContainsString('id="gt-prev-btn"', $engineSource);
        $this->assertStringContainsString('id="gt-next-btn"', $engineSource);
        $this->assertStringContainsString('id="gt-progress-fill"', $engineSource);
    }
}
