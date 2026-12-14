<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\VisitingLecture;
use App\Support\ExcelFormulaSanitizer;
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
    use AppliesExportFilters, AppliesDashboardExcelTheme;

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
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen,
            $row->judul_kegiatan,
            $row->institusi_tujuan,
            $row->tingkat_rekognisi,
            $row->topik,
            $row->tahun_kegiatan,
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
                    'DATA VISITING LECTURE DOSEN',
                    'Rekapitulasi Visiting Lecture',
                    ['center_columns' => ['D', 'F', 'G']]
                );
            },
        ];
    }
}

