<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Penghargaan;
use App\Support\ExcelFormulaSanitizer;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class PenghargaanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters, AppliesDashboardExcelTheme;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = Penghargaan::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId
                ? Penghargaan::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('penghargaan_id')
                            ->from('kolaborator_penghargaans')
                            ->where('dosen_id', $dosenId);
                    })
                    ->get()
                : collect();
        }

        return $this->applyExportFilters($rows, 'tahun', [
            'nama_dosen',
            'nama_penghargaan',
            'jenis_penghargaan',
            'instansi_pemberi',
            'tingkat_penghargaan',
            'tahun',
            'status',
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Nama Penghargaan',
            'Jenis Penghargaan',
            'Instansi Pemberi',
            'Tingkat Penghargaan',
            'Tahun',
            'Status',
        ];
    }

    public function map($row): array
    {
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen,
            $row->nama_penghargaan,
            $row->jenis_penghargaan,
            $row->instansi_pemberi,
            $row->tingkat_penghargaan,
            $row->tahun,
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
                    'DATA PENGHARGAAN DOSEN',
                    'Rekapitulasi Penghargaan',
                    ['center_columns' => ['E', 'F', 'G']]
                );
            },
        ];
    }
}
