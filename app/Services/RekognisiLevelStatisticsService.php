<?php

namespace App\Services;

use App\Models\Penghargaan;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\VisitingLecture;
use Illuminate\Support\Facades\DB;

class RekognisiLevelStatisticsService
{
    /**
     * Definisi 4 kategori tingkatan rekognisi yang ditampilkan pada grafik.
     */
    public const LEVEL_DEFINITIONS = [
        'internasional' => [
            'label' => 'Internasional',
            'color' => '#006A71',
            'bg_soft' => '#E0F4F5',
        ],
        'nasional' => [
            'label' => 'Nasional',
            'color' => '#2A9D8F',
            'bg_soft' => '#E6F6F4',
        ],
        'regional' => [
            'label' => 'Regional / Wilayah',
            'color' => '#F4A261',
            'bg_soft' => '#FEF3E7',
        ],
        'lokal' => [
            'label' => 'Lokal',
            'color' => '#5F9AB8',
            'bg_soft' => '#EAF3F8',
        ],
    ];

    /**
     * Normalisasi teks tingkatan dari 4 tabel ke kunci standar.
     * "Regional" (Rekognisi, Rekognisi Lainnya, Visiting Lecture) dan
     * "Wilayah" (Penghargaan) dipetakan ke kunci yang sama ('regional').
     */
    public static function normalizeLevel(?string $rawLevel): ?string
    {
        if ($rawLevel === null) {
            return null;
        }

        $normalized = strtolower(trim($rawLevel));

        return match ($normalized) {
            'internasional' => 'internasional',
            'nasional' => 'nasional',
            'regional', 'wilayah' => 'regional',
            'lokal' => 'lokal',
            default => null,
        };
    }

    /**
     * Menghitung persentase tiap level terhadap total menggunakan Largest Remainder Method
     * sehingga penjumlahan seluruh persentase selalu tepat 100% apabila total > 0.
     *
     * @param  array<string, int>  $counts
     * @return array<string, float>
     */
    public static function calculatePercentages(array $counts, int $precision = 1): array
    {
        $total = array_sum($counts);

        if ($total <= 0) {
            $zeros = [];
            foreach ($counts as $key => $_) {
                $zeros[$key] = 0.0;
            }
            return $zeros;
        }

        $factor = (int) pow(10, $precision);
        $targetUnits = 100 * $factor;

        $floored = [];
        $remainders = [];
        $order = [];
        $index = 0;

        foreach ($counts as $key => $count) {
            $exact = ($count / $total) * $targetUnits;
            $floored[$key] = (int) floor($exact);
            $remainders[$key] = $exact - $floored[$key];
            $order[$key] = $index++;
        }

        $remainingUnits = $targetUnits - array_sum($floored);

        $sortedKeys = array_keys($counts);
        usort($sortedKeys, function (string $a, string $b) use ($remainders, $counts, $order): int {
            $diff = $remainders[$b] <=> $remainders[$a];
            if ($diff !== 0) {
                return $diff;
            }

            $countDiff = $counts[$b] <=> $counts[$a];
            if ($countDiff !== 0) {
                return $countDiff;
            }

            return $order[$a] <=> $order[$b];
        });

        for ($i = 0; $i < $remainingUnits && $i < count($sortedKeys); $i++) {
            $key = $sortedKeys[$i];
            if ($counts[$key] > 0) {
                $floored[$key]++;
            }
        }

        $percentages = [];
        foreach ($counts as $key => $_) {
            $percentages[$key] = round($floored[$key] / $factor, $precision);
        }

        return $percentages;
    }

    /**
     * Format angka persentase agar rapi (misal 25.0 -> "25%", 33.3 -> "33.3%").
     */
    public static function formatPercentage(float $value): string
    {
        $formatted = number_format($value, 1, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return ($trimmed === '' ? '0' : $trimmed) . '%';
    }

    /**
     * Mengambil statistik persentase level rekognisi berstatus "Disetujui"
     * untuk dosen tertentu dari 4 modul yang memiliki kolom tingkatan:
     * Rekognisi, Rekognisi Lainnya, Visiting Lecture, dan Penghargaan.
     *
     * @return array<string, mixed>
     */
    public static function getForDosen(?int $dosenId): array
    {
        $counts = [
            'internasional' => 0,
            'nasional' => 0,
            'regional' => 0,
            'lokal' => 0,
        ];

        if ($dosenId !== null) {
            // 1. Rekognisi (kolom: tingkat)
            $rekognisiRows = Rekognisi::select('tingkat as level', DB::raw('COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where('status', 'Disetujui')
                ->where(function ($q) {
                    $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                })
                ->whereNotNull('tingkat')
                ->groupBy('tingkat')
                ->get();

            // 2. Rekognisi Lainnya (kolom: tingkat_rekognisi)
            $rekognisiLainnyaRows = RekognisiLainnya::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where('status', 'Disetujui')
                ->whereNotNull('tingkat_rekognisi')
                ->groupBy('tingkat_rekognisi')
                ->get();

            // 3. Visiting Lecture (kolom: tingkat_rekognisi)
            $visitingLectureRows = VisitingLecture::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where('status', 'Disetujui')
                ->whereNotNull('tingkat_rekognisi')
                ->groupBy('tingkat_rekognisi')
                ->get();

            // 4. Penghargaan (kolom: tingkat_penghargaan)
            $penghargaanRows = Penghargaan::select('tingkat_penghargaan as level', DB::raw('COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where('status', 'Disetujui')
                ->whereNotNull('tingkat_penghargaan')
                ->groupBy('tingkat_penghargaan')
                ->get();

            // 5. Sertifikasi (kolom: tingkat_rekognisi)
            $sertifikasiRows = Sertifikasi::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where('status', 'Disetujui')
                ->whereNotNull('tingkat_rekognisi')
                ->groupBy('tingkat_rekognisi')
                ->get();

            // 6. Publikasi (kolom: tingkat_rekognisi)
            $publikasiRows = Publikasi::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where('status', 'Disetujui')
                ->whereNotNull('tingkat_rekognisi')
                ->groupBy('tingkat_rekognisi')
                ->get();

            foreach ([$rekognisiRows, $rekognisiLainnyaRows, $visitingLectureRows, $penghargaanRows, $sertifikasiRows, $publikasiRows] as $rows) {
                foreach ($rows as $row) {
                    $key = self::normalizeLevel($row->level);
                    if ($key !== null) {
                        $counts[$key] += (int) $row->total;
                    }
                }
            }
        }

        $total = array_sum($counts);
        $percentages = self::calculatePercentages($counts, 1);

        $levels = [];
        foreach (self::LEVEL_DEFINITIONS as $key => $meta) {
            $pct = $percentages[$key];
            $levels[] = [
                'key' => $key,
                'label' => $meta['label'],
                'count' => $counts[$key],
                'percentage' => $pct,
                'percentage_formatted' => self::formatPercentage($pct),
                'color' => $meta['color'],
                'bg_soft' => $meta['bg_soft'],
            ];
        }

        return [
            'is_empty' => $total === 0,
            'total' => $total,
            'total_percentage' => $total > 0 ? round(array_sum($percentages), 1) : 0.0,
            'levels' => $levels,
        ];
    }

    /**
     * Mengambil rincian jumlah dan persentase per kombinasi (Level x Jenis Rekognisi)
     * berstatus "Disetujui" untuk dosen tertentu dari 4 modul yang memiliki kolom tingkatan.
     * Metode terpisah ini tidak mengubah hasil maupun perilaku getForDosen().
     *
     * @return array<string, mixed>
     */
    public static function getDetailBreakdownForDosen(?int $dosenId): array
    {
        $jenisDefinitions = [
            'rekognisi' => 'Rekognisi',
            'rekognisi_lainnya' => 'Rekognisi Lainnya',
            'visiting_lecture' => 'Visiting Lecture',
            'penghargaan' => 'Penghargaan',
            'sertifikasi' => 'Sertifikasi',
            'publikasi' => 'Publikasi',
        ];

        $matrix = [];
        $latestIds = [];
        foreach (array_keys(self::LEVEL_DEFINITIONS) as $levelKey) {
            foreach (array_keys($jenisDefinitions) as $jenisKey) {
                $matrix[$levelKey][$jenisKey] = 0;
                $latestIds[$levelKey][$jenisKey] = null;
            }
        }

        if ($dosenId !== null) {
            $sources = [
                'rekognisi' => Rekognisi::select('tingkat as level', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id'))
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'Disetujui')
                    ->where(function ($q) {
                        $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                    })
                    ->whereNotNull('tingkat')
                    ->groupBy('tingkat')
                    ->get(),

                'rekognisi_lainnya' => RekognisiLainnya::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id'))
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->groupBy('tingkat_rekognisi')
                    ->get(),

                'visiting_lecture' => VisitingLecture::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id'))
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->groupBy('tingkat_rekognisi')
                    ->get(),

                'penghargaan' => Penghargaan::select('tingkat_penghargaan as level', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id'))
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_penghargaan')
                    ->groupBy('tingkat_penghargaan')
                    ->get(),

                'sertifikasi' => Sertifikasi::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id'))
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->groupBy('tingkat_rekognisi')
                    ->get(),

                'publikasi' => Publikasi::select('tingkat_rekognisi as level', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id'))
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->groupBy('tingkat_rekognisi')
                    ->get(),
            ];

            foreach ($sources as $jenisKey => $rows) {
                foreach ($rows as $row) {
                    $levelKey = self::normalizeLevel($row->level);
                    if ($levelKey !== null) {
                        $matrix[$levelKey][$jenisKey] += (int) $row->total;
                        $candidateId = (int) $row->latest_id;
                        if ($candidateId > 0) {
                            $currentId = $latestIds[$levelKey][$jenisKey] ?? 0;
                            $latestIds[$levelKey][$jenisKey] = max($currentId, $candidateId);
                        }
                    }
                }
            }
        }

        // Kumpulkan hanya kombinasi (level, jenis) yang memiliki data > 0 sesuai urutan standar level
        $nonZeroCounts = [];
        $rowMeta = [];
        foreach (self::LEVEL_DEFINITIONS as $levelKey => $levelMeta) {
            foreach ($jenisDefinitions as $jenisKey => $jenisLabel) {
                $count = $matrix[$levelKey][$jenisKey];
                if ($count > 0) {
                    $compositeKey = $levelKey . '|' . $jenisKey;
                    $latestId = $latestIds[$levelKey][$jenisKey];
                    $actionUrl = self::resolveDetailActionUrl($jenisKey, $count, $latestId);
                    $actionTitle = $count === 1
                        ? 'Buka Detail ' . $jenisLabel
                        : 'Buka Daftar ' . $jenisLabel . ' (' . $count . ' data)';

                    $nonZeroCounts[$compositeKey] = $count;
                    $rowMeta[$compositeKey] = [
                        'level_key' => $levelKey,
                        'level_label' => $levelMeta['label'],
                        'level_color' => $levelMeta['color'],
                        'level_bg_soft' => $levelMeta['bg_soft'],
                        'jenis_key' => $jenisKey,
                        'jenis_label' => $jenisLabel,
                        'count' => $count,
                        'action_url' => $actionUrl,
                        'action_title' => $actionTitle,
                    ];
                }
            }
        }

        $total = array_sum($nonZeroCounts);
        $percentages = self::calculatePercentages($nonZeroCounts, 1);

        $detailRows = [];
        foreach ($rowMeta as $compositeKey => $meta) {
            $pct = $percentages[$compositeKey] ?? 0.0;
            $detailRows[] = array_merge($meta, [
                'percentage' => $pct,
                'percentage_formatted' => self::formatPercentage($pct),
            ]);
        }

        return [
            'is_empty' => $total === 0,
            'total' => $total,
            'total_percentage' => $total > 0 ? round(array_sum($percentages), 1) : 0.0,
            'rows' => $detailRows,
        ];
    }

    /**
     * Menentukan URL tujuan tombol aksi (ikon mata) pada tabel Detail Persentase Level Rekognisi.
     * Jika jumlah data pada kombinasi tersebut 1, arahkan langsung ke halaman detail rekognisi terkait.
     * Jika lebih dari 1, arahkan ke halaman daftar jenis rekognisi terkait.
     */
    protected static function resolveDetailActionUrl(string $jenisKey, int $count, ?int $latestId): string
    {
        if ($count === 1 && $latestId !== null && $latestId > 0) {
            return match ($jenisKey) {
                'rekognisi' => route('detail.rekognisi', ['rekognisi_id' => $latestId, 'from' => 'dashboard']),
                'rekognisi_lainnya' => route('rekognisi-lainnya.show', ['id' => $latestId, 'from' => 'dashboard']),
                'visiting_lecture' => route('detail.visiting-lecture', ['id' => $latestId, 'from' => 'dashboard']),
                'penghargaan' => route('detail.penghargaan', ['id' => $latestId, 'from' => 'dashboard']),
                'sertifikasi' => route('detail.sertifikasi', ['id' => $latestId, 'from' => 'dashboard']),
                'publikasi' => route('detail.publikasi', ['publikasi_id' => $latestId, 'from' => 'dashboard']),
                default => route('rekognisi.dosen.hub'),
            };
        }

        return match ($jenisKey) {
            'rekognisi' => route('rekognisi.dosen'),
            'rekognisi_lainnya' => route('rekognisi-lainnya.index'),
            'visiting_lecture' => route('visiting-lecture.index'),
            'penghargaan' => route('penghargaan.index'),
            'sertifikasi' => route('sertifikasi.index'),
            'publikasi' => route('publikasi.dosen'),
            default => route('rekognisi.dosen.hub'),
        };
    }
}
