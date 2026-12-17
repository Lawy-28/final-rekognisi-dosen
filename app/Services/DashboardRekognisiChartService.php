<?php

namespace App\Services;

use App\Models\AnggotaProfesi;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardRekognisiChartService
{
    public const MIN_YEAR = 2000;
    public const MAX_YEAR = 2099;

    /**
     * 10 warna identitas kategori Legacy (tidak boleh dipakai ulang oleh kategori Dynamic).
     *
     * @var array<int, string>
     */
    public const LEGACY_CATEGORY_COLORS = [
        '#6C5B7B', // Rekognisi
        '#2A9D8F', // Publikasi
        '#E76F51', // HKI
        '#E9C46A', // Penelitian
        '#5F9AB8', // Pengabdian
        '#9D4EDD', // Rekognisi Lainnya
        '#0284C7', // Visiting Lecture
        '#F59E0B', // Penghargaan
        '#10B981', // Sertifikasi
        '#006A71', // Anggota Profesi
    ];

    /**
     * Palet warna kontras tinggi khusus kategori Dynamic (bebas tabrakan dengan 10 warna Legacy).
     *
     * @var array<int, string>
     */
    public const DYNAMIC_COLOR_PALETTE = [
        '#DC2626',
        '#2563EB',
        '#DB2777',
        '#65A30D',
        '#EA580C',
        '#4F46E5',
        '#0891B2',
        '#BE185D',
        '#B45309',
        '#7C3AED',
        '#059669',
        '#E11D48',
        '#0369A1',
        '#9333EA',
        '#CA8A04',
        '#4338CA',
    ];

    /**
     * Resolver warna deterministik untuk satu kategori Dynamic.
     *
     * - Menghindari #006A71 serta seluruh 10 warna Legacy.
     * - Mempertahankan accent_color valid bila unik dan tidak bertabrakan.
     * - Jika kosong/tidak valid/bertabrakan, memilih warna deterministik berbasis slug.
     *
     * @param  array<int, string>  $usedColors
     */
    public static function resolveDynamicCategoryColor(FormDefinition $category, array $usedColors = []): string
    {
        $forbidden = array_map('strtoupper', array_merge(self::LEGACY_CATEGORY_COLORS, $usedColors));
        $forbiddenLookup = array_fill_keys($forbidden, true);

        $rawAccent = is_string($category->accent_color) ? strtoupper(trim($category->accent_color)) : '';
        if (preg_match('/^#[0-9A-F]{6}$/', $rawAccent) === 1 && ! isset($forbiddenLookup[$rawAccent])) {
            return $rawAccent;
        }

        $identity = strtolower(trim((string) ($category->slug ?: $category->id)));
        $palette = self::DYNAMIC_COLOR_PALETTE;
        $paletteCount = count($palette);
        $startIndex = ((int) sprintf('%u', crc32($identity))) % $paletteCount;

        for ($offset = 0; $offset < $paletteCount; $offset++) {
            $candidate = strtoupper($palette[($startIndex + $offset) % $paletteCount]);
            if (! isset($forbiddenLookup[$candidate])) {
                return $candidate;
            }
        }

        // Fallback deterministik jika jumlah kategori aktif melebihi kapasitas palet
        for ($attempt = 0; $attempt < 36; $attempt++) {
            $hash = (int) sprintf('%u', crc32($identity . ':ext:' . $attempt));
            $hue = $hash % 360;
            $candidate = self::hslToHex($hue, 68, 44);
            if (! isset($forbiddenLookup[$candidate])) {
                return $candidate;
            }
        }

        return '#DC2626';
    }

    /**
     * Resolve warna stabil untuk sekumpulan kategori Dynamic secara konsisten.
     * Diproses dalam urutan kanonik `id ASC` agar perubahan `sort_order` atau penambahan
     * kategori baru tidak pernah menggeser warna kategori lama.
     *
     * @param  iterable<int, FormDefinition>  $categories
     * @return array<int, string>  Map [form_definition_id => '#RRGGBB']
     */
    public static function resolveDynamicCategoryColors(iterable $categories): array
    {
        $list = [];
        foreach ($categories as $cat) {
            $list[] = $cat;
        }

        usort($list, fn (FormDefinition $a, FormDefinition $b): int => ((int) $a->id) <=> ((int) $b->id));

        $legacyLookup = array_fill_keys(array_map('strtoupper', self::LEGACY_CATEGORY_COLORS), true);
        $resolved = [];
        $usedColors = [];
        $usedLookup = [];

        // Pass 1: Kunci kategori yang sudah memiliki accent_color valid, unik, dan non-Legacy
        foreach ($list as $cat) {
            $rawAccent = is_string($cat->accent_color) ? strtoupper(trim($cat->accent_color)) : '';
            if (
                preg_match('/^#[0-9A-F]{6}$/', $rawAccent) === 1
                && ! isset($legacyLookup[$rawAccent])
                && ! isset($usedLookup[$rawAccent])
            ) {
                $resolved[(int) $cat->id] = $rawAccent;
                $usedColors[] = $rawAccent;
                $usedLookup[$rawAccent] = true;
            }
        }

        // Pass 2: Resolve deterministik untuk kategori lainnya tanpa menggeser warna kategori lama
        foreach ($list as $cat) {
            $catId = (int) $cat->id;
            if (isset($resolved[$catId])) {
                continue;
            }

            $color = self::resolveDynamicCategoryColor($cat, $usedColors);
            $resolved[$catId] = $color;
            $usedColors[] = $color;
            $usedLookup[$color] = true;
        }

        return $resolved;
    }

    private static function hslToHex(int $h, int $s, int $l): string
    {
        $hNorm = (($h % 360) + 360) % 360;
        $sNorm = max(0, min(100, $s)) / 100;
        $lNorm = max(0, min(100, $l)) / 100;

        $c = (1 - abs(2 * $lNorm - 1)) * $sNorm;
        $x = $c * (1 - abs(fmod($hNorm / 60, 2) - 1));
        $m = $lNorm - ($c / 2);

        if ($hNorm < 60) {
            [$r1, $g1, $b1] = [$c, $x, 0];
        } elseif ($hNorm < 120) {
            [$r1, $g1, $b1] = [$x, $c, 0];
        } elseif ($hNorm < 180) {
            [$r1, $g1, $b1] = [0, $c, $x];
        } elseif ($hNorm < 240) {
            [$r1, $g1, $b1] = [0, $x, $c];
        } elseif ($hNorm < 300) {
            [$r1, $g1, $b1] = [$x, 0, $c];
        } else {
            [$r1, $g1, $b1] = [$c, 0, $x];
        }

        $r = (int) round(($r1 + $m) * 255);
        $g = (int) round(($g1 + $m) * 255);
        $b = (int) round(($b1 + $m) * 255);

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    /**
     * Rentang 5 tahun terakhir hingga tahun berjalan (dibatasi 2000–2099).
     * Contoh saat tahun berjalan 2026 -> [2022, 2023, 2024, 2025, 2026].
     *
     * @return array<int, int>
     */
    public static function defaultYears(?int $referenceYear = null): array
    {
        $current = $referenceYear ?? (int) date('Y');
        $endYear = max(self::MIN_YEAR, min(self::MAX_YEAR, $current));
        $startYear = max(self::MIN_YEAR, $endYear - 4);

        return range($startYear, $endYear);
    }

    /**
     * Resolve rentang tahun tervalidasi dalam standar 2000–2099.
     *
     * @return array<int, int>
     */
    public static function resolveYears(?int $startYear = null, ?int $endYear = null, ?int $referenceYear = null): array
    {
        $default = self::defaultYears($referenceYear);
        $start = $startYear ?? min($default);
        $end = $endYear ?? max($default);

        $start = max(self::MIN_YEAR, min(self::MAX_YEAR, $start));
        $end = max(self::MIN_YEAR, min(self::MAX_YEAR, $end));

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        return range($start, $end);
    }

    /**
     * Ambil agregasi jumlah record asli per tahun (semua status) untuk seluruh 10 kategori
     * dengan cakupan global (seluruh Dosen), identik dengan cakupan Dashboard Admin.
     *
     * @return array<string, array<int, int>>
     */
    public static function getGlobalByYear(?int $startYear = null, ?int $endYear = null): array
    {
        return self::aggregateAllCategories(null, $startYear, $endYear);
    }

    /**
     * Ambil agregasi jumlah record asli per tahun (semua status) untuk seluruh 10 kategori
     * sesuai cakupan akses role user yang sedang login (termasuk relasi kolaborator tanpa duplikasi).
     *
     * @return array<string, array<int, int>>
     */
    public static function getAllByYearForUser(User $user, ?int $startYear = null, ?int $endYear = null): array
    {
        $isGlobalScope = in_array($user->role, ['admin', 'tendik'], true);
        $dosenIds = null;

        if (!$isGlobalScope) {
            $dosenIds = $user->role === 'penanggung_jawab'
                ? $user->accessibleDosenIds()
                : ($user->dosen ? [$user->dosen->id] : []);

            if (empty($dosenIds)) {
                return [
                    'rekognisiByYear' => [],
                    'publikasiByYear' => [],
                    'hkiByYear' => [],
                    'penelitianByYear' => [],
                    'pengabdianByYear' => [],
                    'rekognisiLainnyaByYear' => [],
                    'visitingLectureByYear' => [],
                    'penghargaanByYear' => [],
                    'sertifikasiByYear' => [],
                    'anggotaProfesiByYear' => [],
                ];
            }
        }

        return self::aggregateAllCategories($dosenIds, $startYear, $endYear);
    }

    /**
     * Ambil seri grafik untuk kategori Dynamic Rekognition aktif (non-arsip, is_system = false)
     * berdasarkan event_year yang valid (2000–2099), mengikuti cakupan akses role user
     * (termasuk relasi kolaborator tanpa duplikasi, semua status dihitung, tidak menghitung
     * submission soft-deleted atau submission tanpa event_year).
     *
     * @return array<int, array{id: int, slug: string, name: string, color: string, byYear: array<int, int>}>
     */
    public static function getDynamicCategoriesByYearForUser(User $user, ?int $startYear = null, ?int $endYear = null): array
    {
        $categories = FormDefinition::dynamic()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'slug', 'name', 'accent_color']);

        if ($categories->isEmpty()) {
            return [];
        }

        $categoryIds = $categories->pluck('id')->all();
        $minYear = $startYear !== null ? max(self::MIN_YEAR, $startYear) : self::MIN_YEAR;
        $maxYear = $endYear !== null ? min(self::MAX_YEAR, $endYear) : self::MAX_YEAR;

        $isGlobalScope = in_array($user->role, ['admin', 'tendik'], true);
        $query = DynamicRekognisiSubmission::query()
            ->whereIn('form_definition_id', $categoryIds)
            ->whereNotNull('event_year')
            ->whereBetween('event_year', [$minYear, $maxYear]);

        if (! $isGlobalScope) {
            $dosenIds = $user->role === 'penanggung_jawab'
                ? $user->accessibleDosenIds()
                : ($user->dosen ? [$user->dosen->id] : []);

            $query->where(function (Builder $q) use ($dosenIds, $user) {
                if (! empty($dosenIds)) {
                    $q->whereIn('dosen_id', $dosenIds)
                        ->orWhereIn('id', function ($sub) use ($dosenIds, $user) {
                            $sub->select('submission_id')
                                ->from('dynamic_rekognisi_collaborators')
                                ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED)
                                ->where(function ($inner) use ($dosenIds, $user) {
                                    $inner->where('user_id', $user->id)
                                        ->orWhereIn('dosen_id', $dosenIds);
                                });
                        });
                } else {
                    $q->whereIn('id', function ($sub) use ($user) {
                        $sub->select('submission_id')
                            ->from('dynamic_rekognisi_collaborators')
                            ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED)
                            ->where('user_id', $user->id);
                    });
                }
            });
        }

        $rows = $query
            ->select(DB::raw('form_definition_id, event_year, COUNT(*) as total'))
            ->groupBy('form_definition_id', 'event_year')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $defId = (int) $row->form_definition_id;
            $yr = (int) $row->event_year;
            if ($yr >= $minYear && $yr <= $maxYear) {
                $grouped[$defId][$yr] = (int) $row->total;
            }
        }

        $resolvedColors = self::resolveDynamicCategoryColors($categories);
        $result = [];
        foreach ($categories as $category) {
            $color = $resolvedColors[(int) $category->id] ?? self::resolveDynamicCategoryColor($category);

            $byYear = $grouped[$category->id] ?? [];
            ksort($byYear);

            $result[] = [
                'id' => (int) $category->id,
                'slug' => (string) $category->slug,
                'name' => (string) $category->name,
                'color' => $color,
                'byYear' => $byYear,
            ];
        }

        return $result;
    }

    /**
     * Ambil statistik kartu kategori Dynamic aktif (Disetujui & Ditolak) dalam 1 query GROUP BY,
     * tanpa memfilter event_year, mengecualikan soft-deleted & kategori arsip/nonaktif,
     * mengikuti cakupan role & kolaborator tanpa duplikasi, serta menggunakan resolver warna
     * deterministik yang sama dengan grafik Dashboard.
     *
     * @return array<int, array{
     *     id: int,
     *     key: string,
     *     slug: string,
     *     label: string,
     *     full_label: string,
     *     count: int,
     *     rejected_count: int,
     *     total_count: int,
     *     rejected_percent: float,
     *     href: string,
     *     color: string,
     *     is_dynamic: bool
     * }>
     */
    public static function getDynamicCategoryCardStatsForUser(User $user): array
    {
        $categories = FormDefinition::dynamic()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'slug', 'name', 'accent_color']);

        if ($categories->isEmpty()) {
            return [];
        }

        $categoryIds = $categories->pluck('id')->all();
        $isGlobalScope = in_array($user->role, ['admin', 'tendik'], true);

        $query = DynamicRekognisiSubmission::query()
            ->whereIn('form_definition_id', $categoryIds);

        if (! $isGlobalScope) {
            $dosenIds = $user->role === 'penanggung_jawab'
                ? $user->accessibleDosenIds()
                : ($user->dosen ? [$user->dosen->id] : []);

            $query->where(function (Builder $q) use ($dosenIds, $user) {
                if (! empty($dosenIds)) {
                    $q->whereIn('dosen_id', $dosenIds)
                        ->orWhereIn('id', function ($sub) use ($dosenIds, $user) {
                            $sub->select('submission_id')
                                ->from('dynamic_rekognisi_collaborators')
                                ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED)
                                ->where(function ($inner) use ($dosenIds, $user) {
                                    $inner->where('user_id', $user->id)
                                        ->orWhereIn('dosen_id', $dosenIds);
                                });
                        });
                } else {
                    $q->whereIn('id', function ($sub) use ($user) {
                        $sub->select('submission_id')
                            ->from('dynamic_rekognisi_collaborators')
                            ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED)
                            ->where('user_id', $user->id);
                    });
                }
            });
        }

        $rows = $query
            ->select(DB::raw('form_definition_id, status, COUNT(*) as total'))
            ->groupBy('form_definition_id', 'status')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $defId = (int) $row->form_definition_id;
            $status = (string) $row->status;
            $counts[$defId][$status] = (int) $row->total;
        }

        $resolvedColors = self::resolveDynamicCategoryColors($categories);
        $cards = [];

        foreach ($categories as $category) {
            $catId = (int) $category->id;
            $slug = (string) $category->slug;
            $name = (string) $category->name;
            $approvedCount = (int) ($counts[$catId][DynamicRekognisiSubmission::STATUS_DISETUJUI] ?? 0);
            $rejectedCount = (int) ($counts[$catId][DynamicRekognisiSubmission::STATUS_DITOLAK] ?? 0);
            $totalCount = (int) array_sum($counts[$catId] ?? []);
            $rejectedPercent = $totalCount > 0 ? ($rejectedCount / $totalCount) * 100 : 0.0;

            $cards[] = [
                'id' => $catId,
                'key' => 'dynamic_' . $slug,
                'slug' => $slug,
                'label' => $name,
                'full_label' => $name . ' Disetujui',
                'count' => $approvedCount,
                'rejected_count' => $rejectedCount,
                'total_count' => $totalCount,
                'rejected_percent' => $rejectedPercent,
                'href' => route('dynamic-rekognisi.index', ['slug' => $slug]),
                'color' => $resolvedColors[$catId] ?? self::resolveDynamicCategoryColor($category),
                'is_dynamic' => true,
            ];
        }

        return $cards;
    }

    /**
     * Agregasi jumlah record asli per tahun untuk seluruh 10 kategori.
     *
     * @param  array<int, int>|null  $dosenIds  null berarti cakupan global (seluruh Dosen).
     * @return array<string, array<int, int>>
     */
    private static function aggregateAllCategories(?array $dosenIds, ?int $startYear, ?int $endYear): array
    {
        return [
            'rekognisiByYear' => self::aggregateIntegerYear(
                Rekognisi::query()->where(function (Builder $q) {
                    $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                }),
                'tahun',
                $dosenIds,
                'kolaborator_rekognisi',
                'rekognisi_id',
                $startYear,
                $endYear
            ),
            'publikasiByYear' => self::aggregateIntegerYear(
                Publikasi::query(),
                'tahun',
                $dosenIds,
                'kolaborator_publikasi',
                'publikasi_id',
                $startYear,
                $endYear
            ),
            'hkiByYear' => self::aggregateIntegerYear(
                Hki::query(),
                'tahun',
                $dosenIds,
                'kolaborator_hki',
                'hki_id',
                $startYear,
                $endYear
            ),
            'penelitianByYear' => self::aggregateIntegerYear(
                Penelitian::query(),
                'tahun',
                $dosenIds,
                'kolaborator_penelitian',
                'penelitian_id',
                $startYear,
                $endYear
            ),
            'pengabdianByYear' => self::aggregateIntegerYear(
                Pengabdian::query(),
                'tahun',
                $dosenIds,
                'kolaborator_pengabdian',
                'pengabdian_id',
                $startYear,
                $endYear
            ),
            'rekognisiLainnyaByYear' => self::aggregateIntegerYear(
                RekognisiLainnya::query(),
                'tahun_rekognisi',
                $dosenIds,
                'kolaborator_rekognisi_lainnyas',
                'rekognisi_lainnya_id',
                $startYear,
                $endYear
            ),
            'visitingLectureByYear' => self::aggregateIntegerYear(
                VisitingLecture::query(),
                'tahun_kegiatan',
                $dosenIds,
                'kolaborator_visiting_lectures',
                'visiting_lecture_id',
                $startYear,
                $endYear
            ),
            'penghargaanByYear' => self::aggregateIntegerYear(
                Penghargaan::query(),
                'tahun',
                $dosenIds,
                'kolaborator_penghargaans',
                'penghargaan_id',
                $startYear,
                $endYear
            ),
            'sertifikasiByYear' => self::aggregateIntegerYear(
                Sertifikasi::query(),
                'tahun_sertifikasi',
                $dosenIds,
                'kolaborator_sertifikasis',
                'sertifikasi_id',
                $startYear,
                $endYear
            ),
            'anggotaProfesiByYear' => self::aggregateAnggotaProfesiYear(
                $dosenIds,
                $startYear,
                $endYear
            ),
        ];
    }

    /**
     * Hitung dataset grafik terfilter untuk rentang tahun tertentu (mengembalikan bilangan bulat asli,
     * tahun tanpa data = 0, seluruh 10 kategori tetap tersedia).
     *
     * @return array{years: array<int, int>, series: array<string, array<int, int>>, totals: array<string, int>, grand_total: int}
     */
    public static function getChartDataForRange(User $user, int $startYear, int $endYear): array
    {
        $years = self::resolveYears($startYear, $endYear);
        $minY = min($years);
        $maxY = max($years);

        $byYear = self::getAllByYearForUser($user, $minY, $maxY);

        $series = [];
        $totals = [];
        $grandTotal = 0;

        foreach ($byYear as $key => $yearMap) {
            $values = [];
            $catTotal = 0;
            foreach ($years as $y) {
                $count = (int) ($yearMap[$y] ?? 0);
                $values[] = $count;
                $catTotal += $count;
            }
            $series[$key] = $values;
            $totals[$key] = $catTotal;
            $grandTotal += $catTotal;
        }

        return [
            'years' => $years,
            'series' => $series,
            'totals' => $totals,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Parse tahun mulai 4 digit (2000–2099) dari string periode_keanggotaan dengan aman terhadap spasi.
     */
    public static function extractAnggotaProfesiYear(?string $periode): ?int
    {
        if ($periode === null) {
            return null;
        }

        $trimmed = trim($periode);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/(\d{4})/', $trimmed, $matches)) {
            $year = (int) $matches[1];
            if ($year >= self::MIN_YEAR && $year <= self::MAX_YEAR) {
                return $year;
            }
        }

        return null;
    }

    /**
     * @param  array<int, int>|null  $dosenIds  null berarti global (admin/tendik)
     * @return array<int, int>
     */
    private static function aggregateIntegerYear(
        Builder $query,
        string $yearColumn,
        ?array $dosenIds,
        string $collabTable,
        string $collabFk,
        ?int $startYear,
        ?int $endYear
    ): array {
        if ($dosenIds !== null) {
            $query->where(function (Builder $q) use ($dosenIds, $collabTable, $collabFk) {
                $q->whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($sub) use ($dosenIds, $collabTable, $collabFk) {
                        $sub->select($collabFk)
                            ->from($collabTable)
                            ->whereIn('dosen_id', $dosenIds)
                            ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED);
                    });
            });
        }

        $minYear = $startYear !== null ? max(self::MIN_YEAR, $startYear) : self::MIN_YEAR;
        $maxYear = $endYear !== null ? min(self::MAX_YEAR, $endYear) : self::MAX_YEAR;

        $rows = $query
            ->select(DB::raw("{$yearColumn} as tahun, COUNT(*) as total"))
            ->whereNotNull($yearColumn)
            ->whereBetween($yearColumn, [$minYear, $maxYear])
            ->groupBy($yearColumn)
            ->pluck('total', 'tahun')
            ->toArray();

        $normalized = [];
        foreach ($rows as $yr => $total) {
            $y = (int) $yr;
            if ($y >= $minYear && $y <= $maxYear) {
                $normalized[$y] = (int) $total;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, int>|null  $dosenIds  null berarti global (admin/tendik)
     * @return array<int, int>
     */
    private static function aggregateAnggotaProfesiYear(
        ?array $dosenIds,
        ?int $startYear,
        ?int $endYear
    ): array {
        $query = AnggotaProfesi::query()->whereNotNull('periode_keanggotaan');

        if ($dosenIds !== null) {
            $query->where(function (Builder $q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($sub) use ($dosenIds) {
                        $sub->select('anggota_profesi_id')
                            ->from('kolaborator_anggota_profesis')
                            ->whereIn('dosen_id', $dosenIds)
                            ->where('claim_status', KolaboratorClaimService::STATUS_CLAIMED);
                    });
            });
        }

        $minYear = $startYear !== null ? max(self::MIN_YEAR, $startYear) : self::MIN_YEAR;
        $maxYear = $endYear !== null ? min(self::MAX_YEAR, $endYear) : self::MAX_YEAR;

        $counts = [];
        foreach ($query->pluck('periode_keanggotaan') as $periode) {
            $year = self::extractAnggotaProfesiYear(is_string($periode) ? $periode : null);
            if ($year !== null && $year >= $minYear && $year <= $maxYear) {
                $counts[$year] = ($counts[$year] ?? 0) + 1;
            }
        }

        ksort($counts);

        return $counts;
    }
}
