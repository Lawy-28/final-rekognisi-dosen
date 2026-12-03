<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesExportFilters;
use App\Models\VisitingLecture;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class VisitingLectureExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = VisitingLecture::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId
                ? VisitingLecture::where('dosen_id', $dosenId)->get()
                : collect();
        }

        return $this->applyExportFilters($rows, 'tahun_kegiatan', [
            'nama_dosen',
            'judul_kegiatan',
            'institusi_tujuan',
            'tingkat_rekognisi',
            'topik',
            'tahun_kegiatan',
            'status',
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Judul Kegiatan',
            'Institusi Tujuan',
            'Tingkat Rekognisi',
            'Topik yang Disampaikan',
            'Tahun Kegiatan',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            $row->nama_dosen,
            $row->judul_kegiatan,
            $row->institusi_tujuan,
            $row->tingkat_rekognisi,
            $row->topik,
            $row->tahun_kegiatan,
            $row->status,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font'      => ['bold' => true],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet;

                foreach (range('A', 'G') as $col) {
                    $sheet->getDelegate()->getColumnDimension($col)->setAutoSize(true);
                }

                $sheet->getStyle('A1:G1')->applyFromArray([
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'color'    => ['rgb' => 'DDEEFF'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color'       => ['argb' => '000000'],
                        ],
                    ],
                ]);

                $rowCount = $sheet->getHighestRow();
                $sheet->getStyle("A1:G{$rowCount}")->applyFromArray([
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color'       => ['argb' => 'AAAAAA'],
                        ],
                    ],
                ]);
            },
        ];
    }
}

