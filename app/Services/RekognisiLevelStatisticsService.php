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
     * Format array statistik 4 level dari map hitungan per kunci level.
     *
     * @param  array<string, int>  $counts
     * @return array<string, mixed>
     */
    protected static function buildLevelStatsPayload(array $counts): array
    {
        $total = array_sum($counts);
        $percentages = self::calculatePercentages($counts, 1);

        $levels = [];
        foreach (self::LEVEL_DEFINITIONS as $key => $meta) {
            $pct = $percentages[$key] ?? 0.0;
            $levels[] = [
                'key' => $key,
                'label' => $meta['label'],
                'count' => (int) ($counts[$key] ?? 0),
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
     * Mengambil statistik persentase level rekognisi berstatus "Disetujui"
     * untuk dosen tertentu dari 6 modul yang memiliki kolom tingkatan,
     * beserta breakdown per tahun (by_year & available_years) untuk filter tahun.
     *
     * @return array<string, mixed>
     */
    public static function getForDosen(?int $dosenId, ?int $tahun = null): array
    {
        $emptyCounts = [
            'internasional' => 0,
            'nasional' => 0,
            'regional' => 0,
            'lokal' => 0,
        ];

        $counts = $emptyCounts;
        $countsByYear = [];

        if ($dosenId !== null) {
            $ownedOrClaimed = function ($query, string $collabTable, string $collabFk) use ($dosenId) {
                return $query->where(function ($q) use ($dosenId, $collabTable, $collabFk) {
                    $q->where('dosen_id', $dosenId)
                        ->orWhereIn('id', function ($sub) use ($dosenId, $collabTable, $collabFk) {
                            $sub->select($collabFk)
                                ->from($collabTable)
                                ->where('dosen_id', $dosenId)
                                ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED);
                        });
                });
            };

            $sources = [
                $ownedOrClaimed(
                    Rekognisi::select('tingkat as level', 'tahun as tahun', DB::raw('COUNT(*) as total')),
                    'kolaborator_rekognisi',
                    'rekognisi_id'
                )
                    ->where('status', 'Disetujui')
                    ->where(function ($q) {
                        $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                    })
                    ->whereNotNull('tingkat')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun', $tahun))
                    ->groupBy('tingkat', 'tahun')
                    ->get(),

                $ownedOrClaimed(
                    RekognisiLainnya::select('tingkat_rekognisi as level', 'tahun_rekognisi as tahun', DB::raw('COUNT(*) as total')),
                    'kolaborator_rekognisi_lainnyas',
                    'rekognisi_lainnya_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun_rekognisi', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun_rekognisi')
                    ->get(),

                $ownedOrClaimed(
                    VisitingLecture::select('tingkat_rekognisi as level', 'tahun_kegiatan as tahun', DB::raw('COUNT(*) as total')),
                    'kolaborator_visiting_lectures',
                    'visiting_lecture_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun_kegiatan', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun_kegiatan')
                    ->get(),

                $ownedOrClaimed(
                    Penghargaan::select('tingkat_penghargaan as level', 'tahun as tahun', DB::raw('COUNT(*) as total')),
                    'kolaborator_penghargaans',
                    'penghargaan_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_penghargaan')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun', $tahun))
                    ->groupBy('tingkat_penghargaan', 'tahun')
                    ->get(),

                $ownedOrClaimed(
                    Sertifikasi::select('tingkat_rekognisi as level', 'tahun_sertifikasi as tahun', DB::raw('COUNT(*) as total')),
                    'kolaborator_sertifikasis',
                    'sertifikasi_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun_sertifikasi', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun_sertifikasi')
                    ->get(),

                $ownedOrClaimed(
                    Publikasi::select('tingkat_rekognisi as level', 'tahun as tahun', DB::raw('COUNT(*) as total')),
                    'kolaborator_publikasi',
                    'publikasi_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun')
                    ->get(),
            ];

            foreach ($sources as $rows) {
                foreach ($rows as $row) {
                    $key = self::normalizeLevel($row->level);
                    if ($key !== null) {
                        $cnt = (int) $row->total;
                        $counts[$key] += $cnt;

                        $yearInt = is_numeric($row->tahun) && (int) $row->tahun > 0 ? (int) $row->tahun : null;
                        if ($yearInt !== null) {
                            if (!isset($countsByYear[$yearInt])) {
                                $countsByYear[$yearInt] = $emptyCounts;
                            }
                            $countsByYear[$yearInt][$key] += $cnt;
                        }
                    }
                }
            }
        }

        krsort($countsByYear, SORT_NUMERIC);
        $availableYears = array_map('intval', array_keys($countsByYear));
        $byYearPayload = [];
        foreach ($countsByYear as $yearKey => $yearCounts) {
            $byYearPayload[(string) $yearKey] = self::buildLevelStatsPayload($yearCounts);
        }

        return array_merge(self::buildLevelStatsPayload($counts), [
            'available_years' => $availableYears,
            'by_year' => $byYearPayload,
        ]);
    }

    /**
     * Mengambil rincian jumlah dan persentase per kombinasi (Level x Jenis Rekognisi x Tahun)
     * berstatus "Disetujui" untuk dosen tertentu dari 6 modul yang memiliki kolom tingkatan.
     *
     * @return array<string, mixed>
     */
    public static function getDetailBreakdownForDosen(?int $dosenId, ?int $tahun = null): array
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
        $yearSet = [];

        if ($dosenId !== null) {
            $ownedOrClaimed = function ($query, string $collabTable, string $collabFk) use ($dosenId) {
                return $query->where(function ($q) use ($dosenId, $collabTable, $collabFk) {
                    $q->where('dosen_id', $dosenId)
                        ->orWhereIn('id', function ($sub) use ($dosenId, $collabTable, $collabFk) {
                            $sub->select($collabFk)
                                ->from($collabTable)
                                ->where('dosen_id', $dosenId)
                                ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED);
                        });
                });
            };

            $sources = [
                'rekognisi' => $ownedOrClaimed(
                    Rekognisi::select('tingkat as level', 'tahun as tahun', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id')),
                    'kolaborator_rekognisi',
                    'rekognisi_id'
                )
                    ->where('status', 'Disetujui')
                    ->where(function ($q) {
                        $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                    })
                    ->whereNotNull('tingkat')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun', $tahun))
                    ->groupBy('tingkat', 'tahun')
                    ->get(),

                'rekognisi_lainnya' => $ownedOrClaimed(
                    RekognisiLainnya::select('tingkat_rekognisi as level', 'tahun_rekognisi as tahun', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id')),
                    'kolaborator_rekognisi_lainnyas',
                    'rekognisi_lainnya_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun_rekognisi', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun_rekognisi')
                    ->get(),

                'visiting_lecture' => $ownedOrClaimed(
                    VisitingLecture::select('tingkat_rekognisi as level', 'tahun_kegiatan as tahun', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id')),
                    'kolaborator_visiting_lectures',
                    'visiting_lecture_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun_kegiatan', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun_kegiatan')
                    ->get(),

                'penghargaan' => $ownedOrClaimed(
                    Penghargaan::select('tingkat_penghargaan as level', 'tahun as tahun', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id')),
                    'kolaborator_penghargaans',
                    'penghargaan_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_penghargaan')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun', $tahun))
                    ->groupBy('tingkat_penghargaan', 'tahun')
                    ->get(),

                'sertifikasi' => $ownedOrClaimed(
                    Sertifikasi::select('tingkat_rekognisi as level', 'tahun_sertifikasi as tahun', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id')),
                    'kolaborator_sertifikasis',
                    'sertifikasi_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun_sertifikasi', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun_sertifikasi')
                    ->get(),

                'publikasi' => $ownedOrClaimed(
                    Publikasi::select('tingkat_rekognisi as level', 'tahun as tahun', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as latest_id')),
                    'kolaborator_publikasi',
                    'publikasi_id'
                )
                    ->where('status', 'Disetujui')
                    ->whereNotNull('tingkat_rekognisi')
                    ->when($tahun !== null, fn ($q) => $q->where('tahun', $tahun))
                    ->groupBy('tingkat_rekognisi', 'tahun')
                    ->get(),
            ];

            foreach ($sources as $jenisKey => $rows) {
                foreach ($rows as $row) {
                    $levelKey = self::normalizeLevel($row->level);
                    if ($levelKey !== null) {
                        $yearInt = is_numeric($row->tahun) && (int) $row->tahun > 0 ? (int) $row->tahun : 0;
                        if ($yearInt > 0) {
                            $yearSet[$yearInt] = true;
                        }

                        $matrix[$levelKey][$jenisKey][$yearInt] = ($matrix[$levelKey][$jenisKey][$yearInt] ?? 0) + (int) $row->total;
                        $candidateId = (int) $row->latest_id;
                        if ($candidateId > 0) {
                            $currentId = $latestIds[$levelKey][$jenisKey][$yearInt] ?? 0;
                            $latestIds[$levelKey][$jenisKey][$yearInt] = max($currentId, $candidateId);
                        }
                    }
                }
            }
        }

        // Kumpulkan hanya kombinasi (level, jenis, tahun) yang memiliki data > 0 sesuai urutan standar level & tahun terbaru
        $nonZeroCounts = [];
        $rowMeta = [];
        foreach (self::LEVEL_DEFINITIONS as $levelKey => $levelMeta) {
            foreach ($jenisDefinitions as $jenisKey => $jenisLabel) {
                $yearBuckets = $matrix[$levelKey][$jenisKey] ?? [];
                if (empty($yearBuckets)) {
                    continue;
                }
                krsort($yearBuckets, SORT_NUMERIC);

                foreach ($yearBuckets as $yearKey => $count) {
                    if ($count > 0) {
                        $yearVal = $yearKey > 0 ? (int) $yearKey : null;
                        $compositeKey = $levelKey . '|' . $jenisKey . '|' . $yearKey;
                        $latestId = $latestIds[$levelKey][$jenisKey][$yearKey] ?? null;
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
                            'tahun' => $yearVal,
                            'count' => $count,
                            'action_url' => $actionUrl,
                            'action_title' => $actionTitle,
                        ];
                    }
                }
            }
        }

        krsort($yearSet, SORT_NUMERIC);
        $availableYears = array_map('intval', array_keys($yearSet));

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
            'available_years' => $availableYears,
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
