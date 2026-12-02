<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Rekognisi;
use App\Http\Controllers\RekognisiController;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class RekognisiDosenExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters;

    public function collection()
    {
        $user = Auth::user();
        $dosenFilter = $user->role === 'admin'
            ? null
            : ($user->role === 'penanggung_jawab' ? $user->accessibleDosenIds() : ($user->dosen ? [$user->dosen->id] : []));
        $rows = RekognisiController::getConsolidatedRekognisiData($dosenFilter);

        return $this->applyExportFilters($rows, 'tahun', [
            'nama_dosen',
            'kategori',
            'bentuk_rekognisi',
            'tahun',
            'status',
        ]);
    }

    public function headings(): array
    {
        return ['Nama Lengkap', 'Jenis Rekognisi', 'Tahun', 'Status'];
    }

    public function map($row): array
    {
        return [
            $row->nama_dosen ?? '-',
            $row->kategori ?? $row->bentuk_rekognisi ?? '-',
            $row->tahun ?? '-',
            $row->status ?? '-',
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

                foreach (range('A', 'D') as $col) {
                    $sheet->getDelegate()->getColumnDimension($col)->setAutoSize(true);
                }

                // Header styling
                $sheet->getStyle('A1:D1')->applyFromArray([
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
                $sheet->getStyle("A1:D{$rowCount}")->applyFromArray([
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

