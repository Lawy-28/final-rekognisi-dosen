<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Sertifikasi;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class SertifikasiExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = Sertifikasi::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId
                ? Sertifikasi::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('sertifikasi_id')
                            ->from('kolaborator_sertifikasis')
                            ->where('dosen_id', $dosenId);
                    })
                    ->get()
                : collect();
        }

        return $this->applyExportFilters($rows, 'tahun_sertifikasi', [
            'nama_dosen',
            'jenis_sertifikasi',
            'no_registrasi_pendidik',
            'no_sk',
            'tingkat_rekognisi',
            'tahun_sertifikasi',
            'status',
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Jenis Sertifikasi',
            'No. Registrasi Pendidik',
            'No. SK',
            'Tingkat Rekognisi',
            'Tahun Sertifikasi',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            $row->nama_dosen,
            $row->jenis_sertifikasi,
            $row->no_registrasi_pendidik,
            $row->no_sk,
            $row->tingkat_rekognisi ?? '-',
            $row->tahun_sertifikasi,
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
                $highestColumn = $sheet->getHighestColumn();
                $highestRow    = $sheet->getHighestRow();

                for ($col = 'A'; $col <= $highestColumn; $col++) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                $sheet->getStyle("A1:{$highestColumn}1")->applyFromArray([
                    'fill' => [
                        'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '9ACBD0'],
                    ],
                ]);

                $sheet->getStyle("A1:{$highestColumn}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color'       => ['rgb' => '000000'],
                        ],
                    ],
                ]);
            },
        ];
    }
}
