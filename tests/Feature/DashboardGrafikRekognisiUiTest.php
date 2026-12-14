<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\User;
use App\Services\DashboardRekognisiChartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardGrafikRekognisiUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_dosen_renders_compact_chart_and_expanded_landscape_popup_hierarchy(): void
    {
        $user = User::factory()->create([
            'email' => 'dosen.grafik@yarsi.ac.id',
        ]);
        $user->role = 'dosen';
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Dr. Grafik Uji',
            'nip' => '198801012020011001',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Keynote Speaker Uji',
            'penyelenggara' => 'Universitas YARSI',
            'kategori' => 'Rekognisi',
            'tingkat' => 'Nasional',
            'tahun' => 2024,
            'status' => 'Disetujui',
        ]);

        Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'judul' => 'Jurnal Uji',
            'jenis' => 'Jurnal',
            'kontributor' => 'Penulis Pertama',
            'penerbit' => 'YARSI Press',
            'tahun' => 2023,
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->get(route('home'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Tampilan ringkas tetap ada dengan tombol ikon Perbesar (tanpa teks)
        $response->assertSee('id="rekognisiChart"', false);
        $response->assertSee('id="btnToggleExpandGrafik"', false);
        $response->assertDontSee('id="labelToggleExpandGrafik"', false);
        $response->assertSee('id="headerTahunRange"', false);

        // 2. Expanded popup tersedia, default tersembunyi, tombol perkecil icon-only tanpa tombol X terpisah
        $response->assertSee('id="detailGrafikModal"', false);
        $response->assertSee('class="hidden grafik-modal-overlay"', false);
        $response->assertSee('id="modalGrafikTitle"', false);
        $response->assertSee('id="btnMinimizeGrafikModal"', false);
        $response->assertDontSee('id="btnCloseGrafikModal"', false);
        $response->assertSee('id="rekognisiChartExpanded"', false);
        $response->assertSee('id="tahunAwal"', false);
        $response->assertSee('id="tahunAkhir"', false);
        $response->assertSee('id="periodeValidationMsg"', false);
        $response->assertSee('id="btnToggleDetailKategori"', false);
        $response->assertSee('aria-expanded="false"', false);
        $response->assertSee('id="panelDetailKategoriContent"', false);
        $response->assertSee('prefers-reduced-motion', false);

        // 3. Verifikasi urutan hierarki dalam popup: Filter Periode Tahun -> Grafik -> Keterangan Warna
        $posFilter = strpos($html, 'id="tahunAwal"');
        $posChart = strpos($html, 'id="rekognisiChartExpanded"');
        $posPanel = strpos($html, 'id="btnToggleDetailKategori"');

        $this->assertNotFalse($posFilter);
        $this->assertNotFalse($posChart);
        $this->assertNotFalse($posPanel);
        $this->assertLessThan($posChart, $posFilter, 'Filter Periode Tahun harus berada di atas Grafik.');
        $this->assertLessThan($posPanel, $posChart, 'Grafik harus berada di atas Keterangan Warna.');

        $response->assertDontSee('id="btnTerapkanPeriode"', false);
        $response->assertSee('skipNull: true', false);
        $response->assertSee('Keterangan Warna / Jenis Rekognisi', false);

        // 4. Seluruh 10 kategori tetap tampil meski datanya 0, dengan switch otomatis ON (>0) / OFF (0)
        for ($i = 0; $i < 10; $i++) {
            $response->assertSee('id="legend-btn-' . $i . '"', false);
            $response->assertSee('id="legend-color-' . $i . '"', false);
            $response->assertSee('id="legend-count-' . $i . '"', false);
            $response->assertSee('id="legend-switch-' . $i . '"', false);
        }

        // Rekognisi (1 data) & Publikasi (1 data) otomatis ON; HKI (0 data) otomatis OFF
        $this->assertMatchesRegularExpression('/id="legend-btn-0"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/id="legend-btn-1"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/id="legend-btn-2"[^>]*aria-pressed="false"/', $html);

        // 5. Jumlah data kategori sesuai dengan data yang dibuat (Rekognisi=1, Publikasi=1, Total=2)
        $this->assertMatchesRegularExpression('/id="legend-count-0"[^>]*>\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/id="legend-count-1"[^>]*>\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/id="modal-total-count"[^>]*>\s*2\s*</', $html);
    }

    public function test_landing_page_grafik_rekognisi_matches_admin_dashboard_default_period_and_ui(): void
    {
        $defaultYears = DashboardRekognisiChartService::defaultYears();
        $minYear = min($defaultYears);
        $maxYear = max($defaultYears);
        $expectedRange = "{$minYear}–{$maxYear}";

        $user = User::factory()->create([
            'email' => 'dosen.landing@yarsi.ac.id',
        ]);
        $user->role = 'dosen';
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Dr. Landing Uji',
            'nip' => '198902022020011002',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        // Data dalam rentang default (termasuk status Draft & Disetujui) -> wajib terhitung
        Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Reviewer Jurnal',
            'penyelenggara' => 'Universitas YARSI',
            'kategori' => 'Rekognisi',
            'tingkat' => 'Nasional',
            'tahun' => $maxYear,
            'status' => 'Draft',
        ]);

        Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'judul' => 'Artikel Landing',
            'jenis' => 'Jurnal',
            'kontributor' => 'Penulis Pertama',
            'penerbit' => 'YARSI Press',
            'tahun' => $minYear,
            'status' => 'Disetujui',
        ]);

        // Data di luar rentang default ($minYear - 1) -> tidak masuk hitungan periode aktif default
        Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Rekognisi Lama',
            'penyelenggara' => 'Universitas YARSI',
            'kategori' => 'Rekognisi',
            'tingkat' => 'Nasional',
            'tahun' => $minYear - 1,
            'status' => 'Disetujui',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Default periode mengikuti Dashboard Admin (5 tahun terakhir hingga tahun berjalan)
        $response->assertSee('id="headerTahunRange">' . $expectedRange . '</span>', false);
        $response->assertSee('Grafik Rekognisi (' . $expectedRange . ')', false);

        // 2. Tombol Detail diganti icon-only expand button sama seperti Dashboard Admin
        $response->assertSee('id="btnToggleExpandGrafik"', false);
        $response->assertSee('id="iconExpandGrafik"', false);
        $response->assertSee('id="iconCollapseGrafik"', false);

        // 3. Expanded Landscape Popup sama seperti Dashboard Admin
        $response->assertSee('id="detailGrafikModal"', false);
        $response->assertSee('class="hidden grafik-modal-overlay"', false);
        $response->assertSee('id="btnMinimizeGrafikModal"', false);
        $response->assertSee('id="rekognisiChartExpanded"', false);
        $response->assertSee('id="tahunAwal"', false);
        $response->assertSee('id="tahunAkhir"', false);
        $response->assertSee('id="btnToggleDetailKategori"', false);
        $response->assertSee('skipNull: true', false);
        $response->assertSee('precision: 0', false);
        $response->assertDontSee('id="btnTerapkanPeriode"', false);

        // 4. Urutan hierarki popup: Filter Periode -> Grafik -> Keterangan Warna
        $posFilter = strpos($html, 'id="tahunAwal"');
        $posChart = strpos($html, 'id="rekognisiChartExpanded"');
        $posPanel = strpos($html, 'id="btnToggleDetailKategori"');

        $this->assertNotFalse($posFilter);
        $this->assertNotFalse($posChart);
        $this->assertNotFalse($posPanel);
        $this->assertLessThan($posChart, $posFilter);
        $this->assertLessThan($posPanel, $posChart);

        // 5. Semua 10 kategori tampil; hitungan awal sesuai periode aktif default (Rekognisi=1, Publikasi=1, Total=2)
        for ($i = 0; $i < 10; $i++) {
            $response->assertSee('id="legend-btn-' . $i . '"', false);
            $response->assertSee('id="legend-count-' . $i . '"', false);
        }
        $this->assertMatchesRegularExpression('/id="legend-btn-0"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/id="legend-btn-1"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/id="legend-btn-2"[^>]*aria-pressed="false"/', $html);
        $this->assertMatchesRegularExpression('/id="legend-count-0"[^>]*>\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/id="legend-count-1"[^>]*>\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/id="modal-total-count"[^>]*>\s*2\s*</', $html);
    }
}
