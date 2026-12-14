<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Pengabdian;
use App\Support\ExcelFormulaSanitizer;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class PengabdianExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters, AppliesDashboardExcelTheme;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = Pengabdian::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId ? Pengabdian::where('dosen_id', $dosenId)->get() : collect();
        }

        return $this->applyExportFilters($rows, 'tahun', [
            'nama_dosen',
            'jabatan',
            'sumber_dana',
            'tahun',
            'status',
        ]);
    }

    public function headings(): array
    {
        return ['Nama Lengkap', 'Jabatan', 'Tahun Pengabdian', 'Besaran Dana', 'Sumber Dana', 'Status'];
    }

    public function map($row): array
    {
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen,
            $row->jabatan,
            $row->tahun,
            $row->besaran_dana,
            $row->sumber_dana,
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
                    'DATA PENGABDIAN KEPADA MASYARAKAT DOSEN',
                    'Rekapitulasi Pengabdian',
                    ['center_columns' => ['C', 'F']]
                );
            },
        ];
    }
}
