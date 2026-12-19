<?php

namespace App\Exports;

use App\Support\ExcelFormulaSanitizer;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class RekognisiLevelDetailExport implements FromArray, WithEvents, WithTitle
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function __construct(
        protected string $namaDosen,
        protected array $rows,
        protected int $totalCount,
        protected float $totalPercentage,
        protected string $keyword = '',
        protected string $jenisFilter = '',
        protected string $levelFilter = '',
        protected string $tahunFilter = '',
    ) {}

    public function title(): string
    {
        return 'Detail Level Rekognisi';
    }

    public function array(): array
    {
        $exportedAt = now()->format('d/m/Y H:i');
        $subtitle = "Nama Dosen: {$this->sanitizeCell($this->namaDosen)}  |  Status: Disetujui  |  Diekspor: {$exportedAt}";
        if ($this->jenisFilter !== '') {
            $subtitle .= '  |  Jenis: ' . $this->sanitizeCell($this->jenisFilter);
        }
        if ($this->levelFilter !== '') {
            $subtitle .= '  |  Level: ' . $this->sanitizeCell($this->levelFilter);
        }
        if ($this->tahunFilter !== '') {
            $subtitle .= '  |  Tahun: ' . $this->sanitizeCell($this->tahunFilter);
        }
        if ($this->keyword !== '') {
            $subtitle .= '  |  Filter: "' . $this->sanitizeCell($this->keyword) . '"';
        }

        $sheetRows = [
            ['DETAIL PERSENTASE LEVEL REKOGNISI DOSEN', '', '', '', '', '', ''],
            [$subtitle, '', '', '', '', '', ''],
            ['', '', '', '', '', '', ''],
            ['NO', 'NAMA LENGKAP', 'JENIS REKOGNISI', 'LEVEL', 'TAHUN', 'JUMLAH', 'PERSENTASE'],
        ];

        foreach ($this->rows as $index => $row) {
            $tahunVal = (isset($row['tahun']) && $row['tahun'] !== null && $row['tahun'] !== '')
                ? (int) $row['tahun']
                : '-';

            $sheetRows[] = [
                $index + 1,
                $this->sanitizeCell($this->namaDosen),
                $this->sanitizeCell((string) ($row['jenis_label'] ?? '-')),
                $this->sanitizeCell((string) ($row['level_label'] ?? '-')),
                $tahunVal,
                (int) ($row['count'] ?? 0),
                (string) ($row['percentage_formatted'] ?? '0%'),
            ];
        }

        $totalPctFormatted = rtrim(rtrim(number_format($this->totalPercentage, 1, '.', ''), '0'), '.');
        $totalPctFormatted = ($totalPctFormatted === '' ? '0' : $totalPctFormatted) . '%';

        $sheetRows[] = [
            'Total',
            '',
            '',
            '',
            '',
            $this->totalCount,
            $totalPctFormatted,
        ];

        return $sheetRows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $dataCount = count($this->rows);
                $headerRow = 4;
                $firstDataRow = 5;
                $lastDataRow = $firstDataRow + $dataCount - 1;
                $totalRow = $firstDataRow + $dataCount;

                // Merge banner & subtitle & total label
                $sheet->mergeCells('A1:G1');
                $sheet->mergeCells('A2:G2');
                $sheet->mergeCells("A{$totalRow}:E{$totalRow}");

                // Column widths
                $sheet->getColumnDimension('A')->setWidth(7);
                $sheet->getColumnDimension('B')->setWidth(32);
                $sheet->getColumnDimension('C')->setWidth(24);
                $sheet->getColumnDimension('D')->setWidth(22);
                $sheet->getColumnDimension('E')->setWidth(11);
                $sheet->getColumnDimension('F')->setWidth(13);
                $sheet->getColumnDimension('G')->setWidth(16);

                // Row heights
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->getRowDimension(3)->setRowHeight(8);
                $sheet->getRowDimension($headerRow)->setRowHeight(24);

                // Title banner styling (Deep Teal #006A71)
                $sheet->getStyle('A1:G1')->applyFromArray([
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

                // Subtitle styling (Soft Teal #E0F4F5)
                $sheet->getStyle('A2:G2')->applyFromArray([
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

                // Table header styling (#9ACBD0 matching Rekognisi Dosen table)
                $sheet->getStyle("A{$headerRow}:G{$headerRow}")->applyFromArray([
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
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '64748B'],
                        ],
                    ],
                ]);

                // Level color map matching dashboard palette
                $levelTextColors = [
                    'internasional' => '006A71',
                    'nasional' => '2A9D8F',
                    'regional' => 'C26D1F',
                    'lokal' => '457B9D',
                ];

                // Data rows styling
                if ($dataCount > 0) {
                    $sheet->getStyle("A{$firstDataRow}:G{$lastDataRow}")->applyFromArray([
                        'font' => [
                            'name' => 'Calibri',
                            'size' => 11,
                            'color' => ['rgb' => '1F2937'],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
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
                        $sheet->getRowDimension($r)->setRowHeight(21);

                        if ($i % 2 === 1) {
                            $sheet->getStyle("A{$r}:G{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        $levelKey = (string) ($this->rows[$i]['level_key'] ?? '');
                        $levelRgb = $levelTextColors[$levelKey] ?? '1F2937';
                        $sheet->getStyle("D{$r}")->getFont()->setBold(true)->getColor()->setRGB($levelRgb);
                        $sheet->getStyle("G{$r}")->getFont()->setBold(true)->getColor()->setRGB('006A71');
                    }

                    $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B{$firstDataRow}:D{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("E{$firstDataRow}:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F{$firstDataRow}:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("F{$firstDataRow}:F{$lastDataRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
                }

                // Total row styling
                $sheet->getRowDimension($totalRow)->setRowHeight(24);
                $sheet->getStyle("A{$totalRow}:G{$totalRow}")->applyFromArray([
                    'font' => [
                        'name' => 'Calibri',
                        'bold' => true,
                        'size' => 11,
                        'color' => ['rgb' => '1F2937'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => 'E0F4F5'],
                    ],
                    'alignment' => [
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
                $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("F{$totalRow}:G{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("F{$totalRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
                $sheet->getStyle("G{$totalRow}")->getFont()->getColor()->setRGB('006A71');

                // Freeze header & print setup
                $sheet->freezePane('A5');
                $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
            },
        ];
    }

    protected function sanitizeCell(string $value): string
    {
        return (string) ExcelFormulaSanitizer::sanitize($value);
    }
}
