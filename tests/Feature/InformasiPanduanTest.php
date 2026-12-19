<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InformasiPanduanTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithRole(string $role, string $email, string $nip): User
    {
        $user = User::create([
            'email' => $email,
            'password' => Hash::make('password123'),
            'auth_provider' => 'local',
        ]);
        $user->role = $role;
        $user->save();

        if ($role === 'admin') {
            Admin::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Admin Panduan',
                'foto_profile' => 'storage/images/profiles/profile.jpeg',
            ]);
        } else {
            Dosen::create([
                'user_id' => $user->id,
                'nama_lengkap' => ucfirst($role) . ' Panduan',
                'nip' => $nip,
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Prodi Teknik Informatika',
                'foto_profile' => 'storage/images/profiles/profile.jpeg',
            ]);
        }

        return $user;
    }

    /**
     * Ekstrak array panduanSteps dari HTML hasil render Blade.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractPanduanSteps(string $html): array
    {
        $matched = preg_match('/const panduanSteps = (\[.*?\]);/s', $html, $m);
        $this->assertSame(1, $matched, 'Variabel JS panduanSteps harus ditemukan di HTML.');
        $decoded = json_decode($m[1], true);
        $this->assertIsArray($decoded, 'JSON panduanSteps harus valid.');

        return $decoded;
    }

    public function test_informasi_panduan_konsisten_dan_sesuai_hak_akses_untuk_semua_4_role(): void
    {
        $cases = [
            'admin' => [
                'expected_steps' => 8,
                'must_see' => [
                    '8 Langkah',
                    'Langkah 1 dari 8',
                    'Penetapan Role Pengguna',
                    'Menu Visi Misi',
                    'Pengelolaan Data Kepegawaian Dosen',
                    'Mode Super Admin (Jika Berwenang)',
                    'Tolak dengan Alasan Wajib',
                    'Unggah Sumber Daya',
                ],
                'must_not_see' => ['6 Langkah', 'Langkah 1 dari 6'],
            ],
            'penanggung_jawab' => [
                'expected_steps' => 8,
                'must_see' => [
                    '8 Langkah',
                    'Langkah 1 dari 8',
                    'Verifikasi Pengajuan Dosen Satu Prodi',
                    'Tolak dengan Alasan Wajib',
                    'Data Kepegawaian Sendiri',
                    'Profil & Avatar Picker',
                    'Isi Nama File Otomatis',
                    'Pratinjau Dokumen Langsung',
                ],
                'must_not_see' => [
                    '6 Langkah',
                    'Langkah 1 dari 6',
                    'Mode Super Admin (Jika Berwenang)',
                    'Penetapan Role Pengguna',
                    'Menu Visi Misi',
                ],
            ],
            'tendik' => [
                'expected_steps' => 7,
                'must_see' => [
                    '7 Langkah',
                    'Langkah 1 dari 7',
                    'Pendampingan Input Data Dosen',
                    'Pilih Dosen Target',
                    'Batas Kewenangan Verifikasi',
                    'Data Kepegawaian Sendiri',
                    'Akses Lihat & Unduh',
                ],
                'must_not_see' => [
                    '6 Langkah',
                    'Langkah 1 dari 6',
                    'Mode Super Admin (Jika Berwenang)',
                    'Penetapan Role Pengguna',
                ],
            ],
            'dosen' => [
                'expected_steps' => 7,
                'must_see' => [
                    '7 Langkah',
                    'Langkah 1 dari 7',
                    'Dashboard & Filter Statistik',
                    'Buka Profil & Avatar Picker',
                    'Menu Data Kepegawaian',
                    'Format PDF, JPG, JPEG, PNG',
                    'Isi Nama File Otomatis',
                    'Baca Alasan Penolakan',
                    'Klaim / Tolak Kolaborasi',
                    'Pratinjau Dokumen Sumber Daya',
                ],
                'must_not_see' => [
                    '6 Langkah',
                    'Langkah 1 dari 6',
                    'Mode Super Admin (Jika Berwenang)',
                    'Penetapan Role Pengguna',
                    'Menu Visi Misi',
                ],
            ],
        ];

        $nipCounter = 8880000001;
        foreach ($cases as $role => $cfg) {
            $user = $this->makeUserWithRole($role, "{$role}.panduan@example.test", (string) $nipCounter++);
            $resp = $this->actingAs($user)->get(route('sumber.daya'));
            $resp->assertStatus(200);
            $html = $resp->getContent();

            $steps = $this->extractPanduanSteps($html);
            $this->assertCount($cfg['expected_steps'], $steps, "Jumlah langkah role {$role} harus {$cfg['expected_steps']}");

            // Pastikan badge nomor langkah pada setiap step konsisten
            foreach ($steps as $idx => $step) {
                $expectedPrefix = 'Langkah ' . ($idx + 1) . ' dari ' . $cfg['expected_steps'] . ' • ';
                $this->assertStringStartsWith($expectedPrefix, $step['badge']);
                $this->assertNotEmpty($step['title']);
                $this->assertNotEmpty($step['description']);
                $this->assertNotEmpty($step['icon']);
                $this->assertCount(4, $step['items'], "Setiap langkah pada role {$role} memiliki 4 poin.");
            }

            $stepsText = json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            $combined = $html . "\n" . $stepsText;

            foreach ($cfg['must_see'] as $text) {
                $this->assertStringContainsString($text, $combined, "Role {$role} harus melihat '{$text}'");
            }
            foreach ($cfg['must_not_see'] as $text) {
                $this->assertStringNotContainsString($text, $combined, "Role {$role} tidak boleh melihat '{$text}'");
            }

            // Pastikan Tutorial Interaktif (pilihan sebelah kanan) tetap utuh
            $this->assertStringContainsString('Panduan Pengguna', $html);
            $this->assertStringContainsString('Pilih Tutorial Interaktif', $html);
            $this->assertStringContainsString("mulaiTutorialInteraktif('pengisian-rekognisi')", $html);

            // Pastikan kontrol navigasi Informasi Panduan lengkap dan tidak duplikat
            $this->assertSame(1, substr_count($html, 'function openPanduanModal()'));
            $this->assertSame(1, substr_count($html, 'function nextPanduanStep()'));
            $this->assertStringContainsString('id="btnSkipPanduan"', $html);
            $this->assertStringContainsString('id="btnPrevPanduan"', $html);
            $this->assertStringContainsString('id="btnNextPanduan"', $html);
        }
    }
}
