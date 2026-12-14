<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\RekognisiLainnya;
use App\Support\ExcelFormulaSanitizer;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class RekognisiLainnyaExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters, AppliesDashboardExcelTheme;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = RekognisiLainnya::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId
                ? RekognisiLainnya::where('dosen_id', $dosenId)->get()
                : collect();
        }

        return $this->applyExportFilters($rows, 'tahun_rekognisi', [
            'nama_dosen',
            'judul_rekognisi',
            'tingkat_rekognisi',
            'penyelenggara_rekognisi',
            'tahun_rekognisi',
            'status',
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Judul Rekognisi',
            'Tahun Rekognisi',
            'Tingkat Rekognisi',
            'Penyelenggara Rekognisi',
            'Status',
        ];
    }

    public function map($row): array
    {
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen,
            $row->judul_rekognisi,
            $row->tahun_rekognisi,
            $row->tingkat_rekognisi,
            $row->penyelenggara_rekognisi,
            $row->status,
        ]);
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
                $this->applyDashboardExcelTheme(
                    $event->sheet->getDelegate(),
                    'DATA REKOGNISI LAINNYA DOSEN',
                    'Rekapitulasi Rekognisi Lainnya',
                    ['center_columns' => ['C', 'D', 'F']]
                );
            },
        ];
    }
}

