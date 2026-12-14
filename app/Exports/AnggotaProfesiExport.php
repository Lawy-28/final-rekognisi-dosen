<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\AnggotaProfesi;
use App\Support\ExcelFormulaSanitizer;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class AnggotaProfesiExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesExportFilters, AppliesDashboardExcelTheme;

    public function collection()
    {
        if (Auth::user()->role === 'admin') {
            $rows = AnggotaProfesi::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $rows = $dosenId
                ? AnggotaProfesi::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('anggota_profesi_id')
                            ->from('kolaborator_anggota_profesis')
                            ->where('dosen_id', $dosenId);
                    })
                    ->get()
                : collect();
        }

        return $this->applyExportFilters($rows, 'periode_keanggotaan', [
            'nama_dosen',
            'nama_organisasi',
            'jenis_organisasi',
            'peran_jabatan',
            'periode_keanggotaan',
            'instansi_profesi',
            'status',
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Nama Organisasi',
            'Jenis Organisasi',
            'Peran/Jabatan',
            'Periode Keanggotaan',
            'Instansi Profesi',
            'Status',
        ];
    }

    public function map($row): array
    {
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen,
            $row->nama_organisasi,
            $row->jenis_organisasi,
            $row->peran_jabatan,
            $row->periode_keanggotaan,
            $row->instansi_profesi,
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
                    'DATA ANGGOTA PROFESI DOSEN',
                    'Rekapitulasi Anggota Profesi',
                    ['center_columns' => ['E', 'G']]
                );
            },
        ];
    }
}
