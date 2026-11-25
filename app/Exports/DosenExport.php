<?php

namespace App\Exports;

use App\Models\Dosen;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DosenExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents, WithCustomValueBinder
{
    protected string $sort;
    protected int $rowNumber = 0;

    public function __construct(string $sort = 'az')
    {
        $this->sort = $sort;
    }

    public function collection()
    {
        $query = Dosen::query();
        $keyword = trim((string) request()->query('keyword', ''));

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('nip', 'like', "%{$keyword}%")
                    ->orWhere('fakultas', 'like', "%{$keyword}%")
                    ->orWhere('prodi', 'like', "%{$keyword}%")
                    ->orWhere('no_telepon', 'like', "%{$keyword}%");
            });
        }

        if ($this->sort === 'za') {
            $query->orderByRaw('LOWER(nama_lengkap) DESC');
        } elseif ($this->sort === 'az') {
            $query->orderByRaw('LOWER(nama_lengkap) ASC');
        }

        return $query->get();
    }

    public function headings(): array
    {
        return ['No', 'Nama Lengkap', 'NIP', 'Fakultas', 'Program Studi', 'Nomor Telepon'];
    }

    public function map($row): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $row->nama_lengkap ?: '-',
            $row->nip ?: '-',
            $row->fakultas ?: '-',
            $row->prodi ?: '-',
            $row->no_telepon ?: '-',
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        // Simpan NIP (kolom C) & Nomor Telepon (kolom F) sebagai teks agar tidak berubah menjadi format eksponensial (1.23E+11)
        if (in_array($cell->getColumn(), ['C', 'F'], true) && $cell->getRow() > 1) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet;
                $rowCount = $sheet->getHighestRow();

                // Auto-size semua kolom agar teks tidak terpotong
                foreach (range('A', 'F') as $col) {
                    $sheet->getDelegate()->getColumnDimension($col)->setAutoSize(true);
                }

                // Tinggi baris header dan data agar rapi
                $sheet->getDelegate()->getRowDimension(1)->setRowHeight(26);
                for ($r = 2; $r <= $rowCount; $r++) {
                    $sheet->getDelegate()->getRowDimension($r)->setRowHeight(22);
                }

                // Styling header (seragam dengan export Excel lainnya)
                $sheet->getStyle('A1:F1')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => 'DDEEFF'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                // Border & vertical alignment seluruh tabel
                $sheet->getStyle("A2:F{$rowCount}")->applyFromArray([
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FFAAAAAA'],
                        ],
                    ],
                ]);

                // Rata tengah untuk kolom No, NIP, dan Nomor Telepon; rata kiri untuk teks nama/fakultas/prodi
                $sheet->getStyle("A2:A{$rowCount}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B2:B{$rowCount}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C2:C{$rowCount}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D2:E{$rowCount}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("F2:F{$rowCount}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}
