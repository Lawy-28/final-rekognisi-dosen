<?php

namespace App\Support;

class YearOptions
{
    public const MIN_YEAR = 2000;
    public const MAX_YEAR = 2099;

    /**
     * Hasilkan daftar pilihan tahun terurut menurun (unik) yang mencakup:
     * - Rentang aktif default (2020 hingga max(tahun sekarang + 5, 2030)), dan
     * - Seluruh tahun aktual (2000–2099) yang dimiliki oleh koleksi data.
     *
     * @param  iterable<mixed>  $items
     * @return array<int, int>
     */
    public static function fromItems(iterable $items, string $field = 'tahun'): array
    {
        $maxDefault = min(self::MAX_YEAR, max((int) date('Y') + 5, 2030));
        $years = range(2020, $maxDefault);

        foreach ($items as $item) {
            $value = is_array($item)
                ? ($item[$field] ?? null)
                : (is_object($item) ? ($item->{$field} ?? null) : $item);

            if ($value === null || $value === '') {
                continue;
            }

            if (is_numeric($value)) {
                $y = (int) $value;
                if ($y >= self::MIN_YEAR && $y <= self::MAX_YEAR) {
                    $years[] = $y;
                }
                continue;
            }

            if (is_string($value) && preg_match_all('/\b(\d{4})\b/', $value, $matches)) {
                foreach ($matches[1] as $matchedYear) {
                    $y = (int) $matchedYear;
                    if ($y >= self::MIN_YEAR && $y <= self::MAX_YEAR) {
                        $years[] = $y;
                    }
                }
            }
        }

        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * Periksa apakah keyword pencarian merupakan angka tahun 4 digit valid (2000–2099).
     */
    public static function isYearKeyword(?string $keyword): bool
    {
        if ($keyword === null) {
            return false;
        }

        $trimmed = trim($keyword);
        if (!preg_match('/^\d{4}$/', $trimmed)) {
            return false;
        }

        $year = (int) $trimmed;
        return $year >= self::MIN_YEAR && $year <= self::MAX_YEAR;
    }
}
