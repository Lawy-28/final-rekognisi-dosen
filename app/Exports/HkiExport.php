<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Hki;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class HkiExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = Hki::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId ? Hki::where('dosen_id', $dosenId)->get() : collect();
        }

        return $this->applyExportFilters($rows, 'tahun', [
            'nama_dosen',
            'hak_cipta',
            'judul',
            'jenis',
            'tahun',
            'status',
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Nama Hak Cipta',
            'Judul',
            'Jenis HKI',
            'Tahun',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            $row->nama_dosen,
            $row->hak_cipta,
            $row->judul,
            $row->jenis,
            $row->tahun,
            $row->status,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet;

                foreach (range('A', 'F') as $col) {
                    $sheet->getDelegate()->getColumnDimension($col)->setAutoSize(true);
                }

                // Set background color for header row
                $sheet->getStyle('A1:F1')->applyFromArray([
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'color' => ['rgb' => 'DDEEFF'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                ]);

                $rowCount = $sheet->getHighestRow();
                $sheet->getStyle("A1:F{$rowCount}")->applyFromArray([
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => 'AAAAAA'],
                        ],
                    ],
                ]);
            },
        ];
    }
}
