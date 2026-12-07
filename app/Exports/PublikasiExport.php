<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Publikasi;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class PublikasiExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = Publikasi::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId ? Publikasi::where('dosen_id', $dosenId)->get() : collect();
        }

        return $this->applyExportFilters($rows, 'tahun', [
            'nama_dosen',
            'kontributor',
            'judul',
            'jenis',
            'tingkat_rekognisi',
            'penerbit',
            'tahun',
            'link_publikasi',
            'status',
        ]);
    }

    public function headings(): array
    {
        return ['Nama Lengkap', 'Kontributor', 'Judul', 'Jenis Publikasi', 'Tingkat Rekognisi', 'Penerbit', 'Tahun', 'Link Publikasi', 'Status'];
    }

    public function map($row): array
    {
        return [
            $row->nama_dosen,
            $row->kontributor,
            $row->judul,
            $row->jenis,
            $row->tingkat_rekognisi ?? '-',
            $row->penerbit,
            $row->tahun,
            $row->link_publikasi ?? '-',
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

                $highestColumn = $sheet->getHighestColumn();

                foreach (range('A', $highestColumn) as $col) {
                    $sheet->getDelegate()->getColumnDimension($col)->setAutoSize(true);
                }

                // Set background color for header row
                $sheet->getStyle("A1:{$highestColumn}1")->applyFromArray([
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
                $sheet->getStyle("A1:{$highestColumn}{$rowCount}")->applyFromArray([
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
