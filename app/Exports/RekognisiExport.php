<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Rekognisi;
use App\Support\ExcelFormulaSanitizer;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class RekognisiExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters, AppliesDashboardExcelTheme;

    public function collection()
    {
        $filter = function ($q) {
            $q->where(function ($sub) {
                $sub->where('kategori', 'Rekognisi')
                    ->orWhereNull('kategori');
            });
        };

        if (Auth::user()->role === 'admin') {
            $rows = Rekognisi::where($filter)->get();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            $rows = !empty($dosenIds) ? Rekognisi::where($filter)->whereIn('dosen_id', $dosenIds)->get() : collect();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId ? Rekognisi::where($filter)->where('dosen_id', $dosenId)->get() : collect();
        }

        return $this->applyExportFilters($rows, 'tahun', [
            'nama_dosen',
            'bentuk_rekognisi',
            'penyelenggara',
            'tingkat_rekognisi',
            'tahun',
            'status',
        ]);
    }

    public function headings(): array
    {
        return ['Nama Lengkap', 'Bentuk Rekognisi', 'Tahun Rekognisi', 'Penyenggara', 'Tingkat Rekognisi', 'Status'];
    }

    public function map($row): array
    {
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen,
            $row->bentuk_rekognisi,
            $row->tahun,
            $row->penyelenggara,
            $row->tingkat,
            $row->status,
        ]);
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
                $this->applyDashboardExcelTheme(
                    $event->sheet->getDelegate(),
                    'DATA REKOGNISI DOSEN',
                    'Rekapitulasi Rekognisi',
                    ['center_columns' => ['C', 'E', 'F']]
                );
            },
        ];
    }
}
