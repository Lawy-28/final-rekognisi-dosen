<?php

namespace Tests\Feature;

use App\Exports\AnggotaProfesiExport;
use App\Exports\DosenExport;
use App\Exports\HkiExport;
use App\Exports\PenelitianExport;
use App\Exports\PengabdianExport;
use App\Exports\PenghargaanExport;
use App\Exports\PublikasiExport;
use App\Exports\RekognisiDosenExport;
use App\Exports\RekognisiExport;
use App\Exports\RekognisiLainnyaExport;
use App\Exports\RekognisiLevelDetailExport;
use App\Exports\SertifikasiExport;
use App\Exports\VisitingLectureExport;
use App\Support\ExcelFormulaSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExcelFormulaInjectionTest extends TestCase
{
    public function test_sanitizer_neutralizes_dangerous_formula_prefixes_and_control_characters(): void
    {
        $payloads = [
            '=SUM(A1:A5)',
            '+cmd|\' /C calc\'!A0',
            '-2+3+cmd|\' /C calc\'!A0',
            '@SUM(1+1)*cmd|\' /C calc\'!A0',
            ' =SUM(A1:A5)',
            "  +1+1",
            "\t=1+1",
            "\r\n=HYPERLINK(\"http://evil.test\")",
            "\n+2+2",
            "\x00=1+1",
        ];

        foreach ($payloads as $payload) {
            $sanitized = ExcelFormulaSanitizer::sanitize($payload);

            $this->assertSame("'" . $payload, $sanitized, "Payload tidak ternetralkan: {$payload}");
            // Ensure idempotency (no double sanitization)
            $this->assertSame($sanitized, ExcelFormulaSanitizer::sanitize($sanitized), "Terjadi double sanitization pada: {$payload}");
        }
    }

    public function test_sanitizer_preserves_safe_values_numbers_dates_null_dash_and_normal_text(): void
    {
        $safeValues = [
            null,
            '',
            '-',
            ' - ',
            0,
            2026,
            -42,
            -12.5,
            1500000.75,
            '-42',
            '-12.5',
            '2026-12-14',
            '14/12/2026',
            '2022-2026',
            'Dr. Ahmad Fauzi, M.Kom.',
            'Teknik Informatika Universitas YARSI',
            'Disetujui',
            true,
            false,
        ];

        foreach ($safeValues as $value) {
            $this->assertSame($value, ExcelFormulaSanitizer::sanitize($value));
        }
    }

    /**
     * @return array<string, array{0: class-string, 1: object, 2: array<int, string>, 3: array<int, mixed>}>
     */
    public static function legacyExportProvider(): array
    {
        return [
            'PublikasiExport' => [
                PublikasiExport::class,
                (object) [
                    'nama_dosen' => '=cmd|\' /C calc\'!A0',
                    'kontributor' => '+1+1',
                    'judul' => ' =HYPERLINK("https://evil.test")',
                    'jenis' => 'Jurnal Nasional',
                    'tingkat_rekognisi' => null,
                    'penerbit' => '@Penerbit',
                    'tahun' => 2026,
                    'link_publikasi' => null,
                    'status' => 'Disetujui',
                ],
                [0 => "'=cmd|' /C calc'!A0", 1 => "'+1+1", 2 => "' =HYPERLINK(\"https://evil.test\")", 5 => "'@Penerbit"],
                [3 => 'Jurnal Nasional', 4 => '-', 6 => 2026, 7 => '-', 8 => 'Disetujui'],
            ],
            'HkiExport' => [
                HkiExport::class,
                (object) [
                    'nama_dosen' => '=1+1',
                    'hak_cipta' => '-2+3',
                    'judul' => "\t=SUM(A1:A2)",
                    'jenis' => 'Hak Cipta',
                    'tahun' => 2025,
                    'status' => 'Diajukan',
                ],
                [0 => "'=1+1", 1 => "'-2+3", 2 => "'\t=SUM(A1:A2)"],
                [3 => 'Hak Cipta', 4 => 2025, 5 => 'Diajukan'],
            ],
            'PenelitianExport' => [
                PenelitianExport::class,
                (object) [
                    'nama_dosen' => 'Dr. Siti',
                    'jabadan' => '@Ketua',
                    'judul' => '=IMPORTXML("http://evil.test","/")',
                    'tahun' => 2026,
                    'besaran_dana' => 15000000,
                    'sumber_dana' => '+Hibah',
                    'status' => 'Disetujui',
                ],
                [1 => "'@Ketua", 2 => "'=IMPORTXML(\"http://evil.test\",\"/\")", 5 => "'+Hibah"],
                [0 => 'Dr. Siti', 3 => 2026, 4 => 15000000, 6 => 'Disetujui'],
            ],
            'PengabdianExport' => [
                PengabdianExport::class,
                (object) [
                    'nama_dosen' => '=SUM(1,2)',
                    'jabatan' => '+Anggota',
                    'tahun' => 2024,
                    'besaran_dana' => 5000000,
                    'sumber_dana' => '-Dana+Internal',
                    'status' => 'Draft',
                ],
                [0 => "'=SUM(1,2)", 1 => "'+Anggota", 4 => "'-Dana+Internal"],
                [2 => 2024, 3 => 5000000, 5 => 'Draft'],
            ],
            'RekognisiExport' => [
                RekognisiExport::class,
                (object) [
                    'nama_dosen' => 'Dr. Budi',
                    'bentuk_rekognisi' => '=cmd|\' /C calc\'!A0',
                    'tahun' => 2026,
                    'penyelenggara' => ' @IEEE',
                    'tingkat' => 'Internasional',
                    'status' => 'Disetujui',
                ],
                [1 => "'=cmd|' /C calc'!A0", 3 => "' @IEEE"],
                [0 => 'Dr. Budi', 2 => 2026, 4 => 'Internasional', 5 => 'Disetujui'],
            ],
            'RekognisiLainnyaExport' => [
                RekognisiLainnyaExport::class,
                (object) [
                    'nama_dosen' => '+Dr. Adi',
                    'judul_rekognisi' => '=1+2',
                    'tahun_rekognisi' => 2025,
                    'tingkat_rekognisi' => 'Nasional',
                    'penyelenggara_rekognisi' => '-Org+X',
                    'status' => 'Disetujui',
                ],
                [0 => "'+Dr. Adi", 1 => "'=1+2", 4 => "'-Org+X"],
                [2 => 2025, 3 => 'Nasional', 5 => 'Disetujui'],
            ],
            'PenghargaanExport' => [
                PenghargaanExport::class,
                (object) [
                    'nama_dosen' => 'Dr. Lina',
                    'nama_penghargaan' => '=BestPaper()',
                    'jenis_penghargaan' => '@Akademik',
                    'instansi_pemberi' => '+YARSI',
                    'tingkat_penghargaan' => 'Nasional',
                    'tahun' => 2026,
                    'status' => 'Disetujui',
                ],
                [1 => "'=BestPaper()", 2 => "'@Akademik", 3 => "'+YARSI"],
                [0 => 'Dr. Lina', 4 => 'Nasional', 5 => 2026, 6 => 'Disetujui'],
            ],
            'SertifikasiExport' => [
                SertifikasiExport::class,
                (object) [
                    'nama_dosen' => 'Dr. Rina',
                    'jenis_sertifikasi' => '=AWS()',
                    'no_registrasi_pendidik' => '+12345',
                    'no_sk' => '-SK+01',
                    'tingkat_rekognisi' => null,
                    'tahun_sertifikasi' => 2026,
                    'status' => 'Disetujui',
                ],
                [1 => "'=AWS()", 2 => "'+12345", 3 => "'-SK+01"],
                [0 => 'Dr. Rina', 4 => '-', 5 => 2026, 6 => 'Disetujui'],
            ],
            'VisitingLectureExport' => [
                VisitingLectureExport::class,
                (object) [
                    'nama_dosen' => 'Dr. Eko',
                    'judul_kegiatan' => '=GuestLecture()',
                    'institusi_tujuan' => '@MIT',
                    'tingkat_rekognisi' => 'Internasional',
                    'topik' => "\r\n=AI",
                    'tahun_kegiatan' => 2025,
                    'status' => 'Disetujui',
                ],
                [1 => "'=GuestLecture()", 2 => "'@MIT", 4 => "'\r\n=AI"],
                [0 => 'Dr. Eko', 3 => 'Internasional', 5 => 2025, 6 => 'Disetujui'],
            ],
            'AnggotaProfesiExport' => [
                AnggotaProfesiExport::class,
                (object) [
                    'nama_dosen' => 'Dr. Fajar',
                    'nama_organisasi' => '=APTIKOM',
                    'jenis_organisasi' => '+Profesi',
                    'peran_jabatan' => '@Pengurus',
                    'periode_keanggotaan' => '2022-2026',
                    'instansi_profesi' => '-Instansi+Profesi',
                    'status' => 'Disetujui',
                ],
                [1 => "'=APTIKOM", 2 => "'+Profesi", 3 => "'@Pengurus", 5 => "'-Instansi+Profesi"],
                [0 => 'Dr. Fajar', 4 => '2022-2026', 6 => 'Disetujui'],
            ],
            'DosenExport' => [
                DosenExport::class,
                (object) [
                    'nama_lengkap' => '=Dr. Injeksi',
                    'nip' => '+19800101',
                    'fakultas' => 'FTI',
                    'prodi' => '@Teknik Informatika',
                    'no_telepon' => '-0812+345',
                ],
                [1 => "'=Dr. Injeksi", 2 => "'+19800101", 4 => "'@Teknik Informatika", 5 => "'-0812+345"],
                [0 => 1, 3 => 'FTI'],
            ],
            'RekognisiDosenExport' => [
                RekognisiDosenExport::class,
                (object) [
                    'nama_dosen' => '=Dr. Konsolidasi',
                    'kategori' => '+Publikasi',
                    'bentuk_rekognisi' => null,
                    'tahun' => 2026,
                    'status' => 'Disetujui',
                ],
                [0 => "'=Dr. Konsolidasi", 1 => "'+Publikasi"],
                [2 => 2026, 3 => 'Disetujui'],
            ],
        ];
    }

    /**
     * @param  class-string  $exportClass
     * @param  array<int, string>  $expectedSanitized
     * @param  array<int, mixed>  $expectedPreserved
     */
    #[DataProvider('legacyExportProvider')]
    public function test_legacy_export_neutralizes_formula_injection_and_preserves_normal_cells(
        string $exportClass,
        object $row,
        array $expectedSanitized,
        array $expectedPreserved,
    ): void {
        $export = new $exportClass();
        $mapped = $export->map($row);

        foreach ($expectedSanitized as $index => $expectedValue) {
            $this->assertSame($expectedValue, $mapped[$index], "{$exportClass} kolom {$index} tidak ternetralkan.");
        }

        foreach ($expectedPreserved as $index => $expectedValue) {
            $this->assertSame($expectedValue, $mapped[$index], "{$exportClass} kolom {$index} berubah secara tidak semestinya.");
        }
    }

    public function test_rekognisi_level_detail_export_uses_consistent_formula_sanitization(): void
    {
        $export = new RekognisiLevelDetailExport(
            ' =SUM(A1)',
            [
                [
                    'jenis_label' => "\t=1+1",
                    'level_label' => '@Nasional',
                    'tahun' => 2025,
                    'count' => 3,
                    'percentage_formatted' => '60%',
                ],
                [
                    'jenis_label' => '+SUM(A1)',
                    'level_label' => "\x00=cmd",
                    'count' => 2,
                    'percentage_formatted' => '40%',
                ],
            ],
            5,
            100.0,
            ' =HYPERLINK("http://evil.test")',
        );

        $rows = $export->array();

        // Subtitle sanitizes namaDosen and keyword
        $this->assertStringContainsString("' =SUM(A1)", (string) $rows[1][0]);
        $this->assertStringContainsString("' =HYPERLINK(\"http://evil.test\")", (string) $rows[1][0]);

        // Header kolom menyertakan TAHUN pada indeks 4
        $this->assertSame(['NO', 'NAMA LENGKAP', 'JENIS REKOGNISI', 'LEVEL', 'TAHUN', 'JUMLAH', 'PERSENTASE'], $rows[3]);

        // Data row 1
        $this->assertSame(1, $rows[4][0]);
        $this->assertSame("' =SUM(A1)", $rows[4][1]);
        $this->assertSame("'\t=1+1", $rows[4][2]);
        $this->assertSame("'@Nasional", $rows[4][3]);
        $this->assertSame(2025, $rows[4][4]);
        $this->assertSame(3, $rows[4][5]);
        $this->assertSame('60%', $rows[4][6]);

        // Data row 2
        $this->assertSame(2, $rows[5][0]);
        $this->assertSame("'+SUM(A1)", $rows[5][2]);
        $this->assertSame("'\x00=cmd", $rows[5][3]);
        $this->assertSame('-', $rows[5][4]);
        $this->assertSame(2, $rows[5][5]);
        $this->assertSame('40%', $rows[5][6]);
    }
}
