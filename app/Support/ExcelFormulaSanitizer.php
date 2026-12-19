<?php

namespace App\Support;

class ExcelFormulaSanitizer
{
    /**
     * Neutralize potential Excel/CSV formula injection payloads while preserving
     * legitimate numbers, negative numeric strings, dates, NULL, '-', and normal text.
     *
     * Idempotent: calling sanitize() multiple times will not double-prefix values.
     */
    public static function sanitize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        if ($value === '' || trim($value) === '-') {
            return $value;
        }

        // Preserve pure negative numeric strings (e.g. "-42", "-12.5") without treating them as formulas.
        if (preg_match('/^\s*-\d+(?:\.\d+)?\s*$/', $value) === 1) {
            return $value;
        }

        // Neutralize strings starting with control characters (\t, \r, \n)
        // or optional leading whitespace/control characters followed by =, +, -, or @.
        if (
            preg_match('/^[\t\r\n]/', $value) === 1
            || preg_match('/^[\s\x00-\x1F\x7F]*[=+\-@]/u', $value) === 1
        ) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Sanitize every cell in an exported row.
     *
     * @param  array<int|string, mixed>  $row
     * @return array<int|string, mixed>
     */
    public static function sanitizeRow(array $row): array
    {
        return array_map(static fn (mixed $cell): mixed => self::sanitize($cell), $row);
    }
}
