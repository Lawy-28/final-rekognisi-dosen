<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Exports\Concerns\AppliesExportFilters;
use App\Models\Rekognisi;
use App\Support\ExcelFormulaSanitizer;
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
    use AppliesExportFilters, AppliesDashboardExcelTheme;

    public function collection()
    {
        $user = Auth::user();
        $dosenFilter = in_array($user->role, ['admin', 'tendik'], true)
            ? null
            : ($user->role === 'penanggung_jawab' ? $user->accessibleDosenIds() : ($user->dosen ? [$user->dosen->id] : []));
        $rows = RekognisiController::getConsolidatedRekognisiData($dosenFilter, $user);

        $jenis = trim((string) request()->query('jenis', ''));
        if ($jenis !== '' && strcasecmp($jenis, 'Semua') !== 0) {
            $rows = $rows->filter(function ($item) use ($jenis) {
                return strcasecmp((string) ($item->kategori ?? ''), $jenis) === 0;
            })->values();
        }

        $tingkat = trim((string) (request()->query('tingkat') ?? request()->query('level') ?? ''));
        if ($tingkat !== '' && strcasecmp($tingkat, 'Semua') !== 0) {
            $rows = $rows->filter(function ($item) use ($tingkat) {
                $itemTingkat = trim((string) ($item->tingkat ?? ''));
                if ($itemTingkat === '' || $itemTingkat === '-') {
                    return false;
                }
                if (strcasecmp($tingkat, 'Regional') === 0) {
                    return strcasecmp($itemTingkat, 'Regional') === 0
                        || strcasecmp($itemTingkat, 'Wilayah') === 0;
                }
                return strcasecmp($itemTingkat, $tingkat) === 0;
            })->values();
        }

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
        return ExcelFormulaSanitizer::sanitizeRow([
            $row->nama_dosen ?? '-',
            $row->kategori ?? $row->bentuk_rekognisi ?? '-',
            $row->tahun ?? '-',
            $row->status ?? '-',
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
                    'REKAPITULASI REKOGNISI DOSEN',
                    'Konsolidasi Seluruh Kategori Rekognisi',
                    ['center_columns' => ['C', 'D']]
                );
            },
        ];
    }
}

