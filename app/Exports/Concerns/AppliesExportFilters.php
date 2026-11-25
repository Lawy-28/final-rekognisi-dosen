<?php

namespace App\Exports\Concerns;

use Illuminate\Support\Collection;

trait AppliesExportFilters
{
    /**
     * Terapkan filter keyword, status, tahun, serta urutan (default=tahun terbaru, newest=input terbaru, oldest=input terlama)
     * dari query string request agar isi Excel sesuai dengan tampilan tabel pengguna.
     *
     * @param Collection $rows
     * @param string $yearField
     * @param array<int, string> $searchFields
     */
    protected function applyExportFilters(Collection $rows, string $yearField, array $searchFields): Collection
    {
        $keyword = trim((string) request()->query('keyword', ''));
        $status  = trim((string) request()->query('status', ''));
        $tahun   = trim((string) request()->query('tahun', ''));
        $sort    = trim((string) request()->query('sort', 'default'));

        // 1. Filter status (Draft, Diajukan, Ditolak, Disetujui)
        if ($status !== '' && strtolower($status) !== 'semua') {
            $statusLower = strtolower($status);
            $rows = $rows->filter(function ($row) use ($statusLower) {
                return strtolower((string) ($row->status ?? '')) === $statusLower;
            });
        }

        // 2. Filter tahun
        if ($tahun !== '') {
            $rows = $rows->filter(function ($row) use ($yearField, $tahun) {
                $val = (string) ($row->{$yearField} ?? '');
                if ($val === $tahun) {
                    return true;
                }
                if (preg_match('/\b(19|20)\d{2}\b/', $val, $m)) {
                    return $m[0] === $tahun;
                }
                return str_contains($val, $tahun);
            });
        }

        // 3. Filter keyword (case-insensitive di seluruh field searchable)
        if ($keyword !== '') {
            $kwLower = mb_strtolower($keyword);
            $rows = $rows->filter(function ($row) use ($searchFields, $kwLower) {
                foreach ($searchFields as $field) {
                    $val = (string) ($row->{$field} ?? '');
                    if ($val !== '' && str_contains(mb_strtolower($val), $kwLower)) {
                        return true;
                    }
                }
                return false;
            });
        }

        // 4. Urutkan sesuai tombol Urutkan / Terbaru / Terlama
        $extractYear = function ($row) use ($yearField): int {
            $val = (string) ($row->{$yearField} ?? '');
            if (preg_match('/\b(19|20)\d{2}\b/', $val, $m)) {
                return (int) $m[0];
            }
            return 0;
        };

        $extractTimestamp = function ($row): int {
            $created = $row->created_at ?? null;
            if ($created instanceof \DateTimeInterface) {
                return $created->getTimestamp();
            }
            if (is_string($created) && $created !== '') {
                $ts = strtotime($created);
                if ($ts !== false) {
                    return $ts;
                }
            }
            return is_numeric($row->id ?? null) ? (int) $row->id : 0;
        };

        $rows = $rows->values();

        if ($sort === 'newest') {
            $rows = $rows->sort(function ($a, $b) use ($extractTimestamp) {
                $cmp = $extractTimestamp($b) <=> $extractTimestamp($a);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
            });
        } elseif ($sort === 'oldest') {
            $rows = $rows->sort(function ($a, $b) use ($extractTimestamp) {
                $cmp = $extractTimestamp($a) <=> $extractTimestamp($b);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ((int) ($a->id ?? 0)) <=> ((int) ($b->id ?? 0));
            });
        } else {
            // Default ("Urutkan"): tahun terbaru dulu, tie-break waktu input terbaru
            $rows = $rows->sort(function ($a, $b) use ($extractYear, $extractTimestamp) {
                $yearCmp = $extractYear($b) <=> $extractYear($a);
                if ($yearCmp !== 0) {
                    return $yearCmp;
                }
                $tsCmp = $extractTimestamp($b) <=> $extractTimestamp($a);
                if ($tsCmp !== 0) {
                    return $tsCmp;
                }
                return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
            });
        }

        return $rows->values();
    }
}
