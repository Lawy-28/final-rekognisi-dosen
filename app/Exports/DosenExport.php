<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Models\Dosen;
use App\Support\ExcelFormulaSanitizer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DosenExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents, WithCustomValueBinder
{
    use AppliesDashboardExcelTheme;

    protected string $sort;
    protected int $rowNumber = 0;

    public function __construct(string $sort = 'az')
    {
        $this->sort = $sort;
    }

    public function collection()
    {
        $query = Dosen::query();
        $keyword = trim((string) request()->query('keyword', ''));

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('nip', 'like', "%{$keyword}%")
                    ->orWhere('fakultas', 'like', "%{$keyword}%")
                    ->orWhere('prodi', 'like', "%{$keyword}%")
                    ->orWhere('no_telepon', 'like', "%{$keyword}%");
            });
        }

        if ($this->sort === 'za') {
            $query->orderByRaw('LOWER(nama_lengkap) DESC');
        } elseif ($this->sort === 'az') {
            $query->orderByRaw('LOWER(nama_lengkap) ASC');
        }

        return $query->get();
    }

    public function headings(): array
    {
        return ['No', 'Nama Lengkap', 'NIP', 'Fakultas', 'Program Studi', 'Nomor Telepon'];
    }

    public function map($row): array
    {
        $this->rowNumber++;

        return ExcelFormulaSanitizer::sanitizeRow([
            $this->rowNumber,
            $row->nama_lengkap ?: '-',
            $row->nip ?: '-',
            $row->fakultas ?: '-',
            $row->prodi ?: '-',
            $row->no_telepon ?: '-',
        ]);
    }

    public function bindValue(Cell $cell, $value)
    {
        // Simpan NIP (kolom C) & Nomor Telepon (kolom F) sebagai teks agar tidak berubah menjadi format eksponensial (1.23E+11)
        if (in_array($cell->getColumn(), ['C', 'F'], true) && $cell->getRow() > 1) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->applyDashboardExcelTheme(
                    $event->sheet->getDelegate(),
                    'DATA DOSEN TERDAFTAR',
                    'Direktori Dosen',
                    [
                        'center_columns' => ['A', 'C', 'F'],
                    ]
                );
            },
        ];
    }
}
