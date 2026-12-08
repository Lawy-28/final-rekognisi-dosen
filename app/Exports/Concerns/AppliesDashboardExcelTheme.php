<?php

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait AppliesDashboardExcelTheme
{
    /**
     * Terapkan tema Excel standar Dashboard Rekognisi Dosen (Deep Teal #006A71 banner,
     * Soft Teal #E0F4F5 subtitle & footer Total, header #9ACBD0, zebra rows #F8FAFC,
     * aksen warna Level & Status, freeze pane, dan print landscape).
     *
     * @param  array<string, mixed>  $options
     */
    protected function applyDashboardExcelTheme(
        Worksheet $sheet,
        string $bannerTitle,
        string $subtitle = '',
        array $options = []
    ): void {
        $headerRowCount = (int) ($options['header_rows'] ?? 1);
        $centerColumns = $options['center_columns'] ?? [];
        $fixedWidths = $options['fixed_widths'] ?? [];
        $rowHeightResolver = $options['row_height_resolver'] ?? null;

        $originalHighestRow = max($headerRowCount, (int) $sheet->getHighestRow());
        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);
        $dataCount = max(0, $originalHighestRow - $headerRowCount);

        // Sisipkan 3 baris di atas: Row 1 Banner Judul, Row 2 Subtitle/Metadata, Row 3 Spacer
        $sheet->insertNewRowBefore(1, 3);

        $headerStartRow = 4;
        $headerEndRow = 3 + $headerRowCount;
        $firstDataRow = $headerEndRow + 1;
        $lastDataRow = $firstDataRow + $dataCount - 1;
        $totalRow = $firstDataRow + $dataCount;

        // Isi & merge Banner (Row 1) + Subtitle (Row 2)
        $exportedAt = now()->format('d/m/Y H:i');
        $metaLine = trim($subtitle) !== ''
            ? trim($subtitle) . "  |  Total: {$dataCount} data  |  Diekspor: {$exportedAt}"
            : "Universitas YARSI  |  Total: {$dataCount} data  |  Diekspor: {$exportedAt}";

        $sheet->setCellValue('A1', strtoupper($bannerTitle));
        $sheet->setCellValue('A2', $metaLine);
        $sheet->mergeCells("A1:{$highestColumn}1");
        $sheet->mergeCells("A2:{$highestColumn}2");

        // Tinggi baris banner, subtitle, spacer, dan header
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(3)->setRowHeight(8);
        for ($hr = $headerStartRow; $hr <= $headerEndRow; $hr++) {
            $sheet->getRowDimension($hr)->setRowHeight(25);
        }

        // Banner Judul (Deep Teal #006A71)
        $sheet->getStyle("A1:{$highestColumn}1")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'bold' => true,
                'size' => 13,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => '006A71'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Subtitle Metadata (Soft Teal #E0F4F5)
        $sheet->getStyle("A2:{$highestColumn}2")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'italic' => true,
                'size' => 10,
                'color' => ['rgb' => '334155'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'E0F4F5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Header Tabel (#9ACBD0)
        $sheet->getStyle("A{$headerStartRow}:{$highestColumn}{$headerEndRow}")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '1F2937'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => '9ACBD0'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '64748B'],
                ],
            ],
        ]);

        // Peta aksen warna teks untuk nilai Level & Status (seragam dengan Dashboard)
        $accentColorMap = [
            'internasional' => '006A71',
            'nasional' => '2A9D8F',
            'regional' => 'C26D1F',
            'regional / wilayah' => 'C26D1F',
            'wilayah' => 'C26D1F',
            'lokal' => '457B9D',
            'disetujui' => '15803D',
            'diajukan' => '1D4ED8',
            'ditolak' => 'B91C1C',
            'draft' => '64748B',
        ];

        // Data Rows
        if ($dataCount > 0) {
            $sheet->getStyle("A{$firstDataRow}:{$highestColumn}{$lastDataRow}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 11,
                    'color' => ['rgb' => '1F2937'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            for ($i = 0; $i < $dataCount; $i++) {
                $r = $firstDataRow + $i;
                $height = is_callable($rowHeightResolver) ? $rowHeightResolver($r, $i) : 22;
                $sheet->getRowDimension($r)->setRowHeight($height);

                if ($i % 2 === 1) {
                    $sheet->getStyle("A{$r}:{$highestColumn}{$r}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F8FAFC');
                }

                // Warnai otomatis sel Level & Status agar seragam dengan Dashboard
                for ($c = 1; $c <= $highestColumnIndex; $c++) {
                    $colLetter = Coordinate::stringFromColumnIndex($c);
                    $val = strtolower(trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue()));
                    if (isset($accentColorMap[$val])) {
                        $sheet->getStyle("{$colLetter}{$r}")->getFont()
                            ->setBold(true)
                            ->getColor()->setRGB($accentColorMap[$val]);
                    }
                }
            }

            foreach ($centerColumns as $colLetter) {
                $sheet->getStyle("{$colLetter}{$firstDataRow}:{$colLetter}{$lastDataRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        // Baris Footer Total
        $sheet->setCellValue("A{$totalRow}", "Total: {$dataCount} Data");
        $sheet->mergeCells("A{$totalRow}:{$highestColumn}{$totalRow}");
        $sheet->getRowDimension($totalRow)->setRowHeight(24);
        $sheet->getStyle("A{$totalRow}:{$highestColumn}{$totalRow}")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '006A71'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'E0F4F5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
                'top' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '006A71'],
                ],
            ],
        ]);

        // Lebar kolom otomatis (atau tetap untuk kolom khusus seperti Foto)
        for ($c = 1; $c <= $highestColumnIndex; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            if (isset($fixedWidths[$colLetter])) {
                $sheet->getColumnDimension($colLetter)->setWidth($fixedWidths[$colLetter]);
            } else {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
        }

        // Freeze header & Landscape print setup
        $sheet->freezePane("A{$firstDataRow}");
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }
}
