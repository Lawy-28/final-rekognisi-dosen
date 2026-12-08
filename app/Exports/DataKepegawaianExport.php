<?php

namespace App\Exports;

use App\Models\Dosen;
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

class DataKepegawaianExport extends DefaultValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithEvents,
    WithCustomValueBinder
{
    protected string $keyword;
    protected string $status;
    protected int $rowNumber = 0;

    public function __construct(string $keyword = '', string $status = 'semua')
    {
        $this->keyword = trim($keyword);
        $this->status = trim($status) ?: 'semua';
    }

    public function collection()
    {
        $query = Dosen::with('dataKepegawaian')
            ->orderByRaw('LOWER(nama_lengkap) ASC');

        if ($this->keyword !== '') {
            $kw = $this->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('nama_lengkap', 'like', "%{$kw}%")
                    ->orWhere('no_telepon', 'like', "%{$kw}%")
                    ->orWhereHas('dataKepegawaian', function ($sub) use ($kw) {
                        $sub->where('tempat_lahir', 'like', "%{$kw}%")
                            ->orWhere('alamat_rumah', 'like', "%{$kw}%")
                            ->orWhere('nomor_serdos', 'like', "%{$kw}%")
                            ->orWhere('jfa_jabatan', 'like', "%{$kw}%")
                            ->orWhere('keterangan', 'like', "%{$kw}%")
                            ->orWhere('bukti_nama_asli', 'like', "%{$kw}%");
                    });
            });
        }

        $rows = $query->get();

        if ($this->status === 'lengkap') {
            $rows = $rows->filter(fn (Dosen $d) => $d->dataKepegawaian && $d->dataKepegawaian->isComplete($d))->values();
        } elseif ($this->status === 'belum_lengkap') {
            $rows = $rows->filter(fn (Dosen $d) => !$d->dataKepegawaian || !$d->dataKepegawaian->isComplete($d))->values();
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            [
                'No',
                'Nama Dosen',
                'Tempat Tgl Lahir',
                'Alamat Rumah Saat ini',
                'NIK (KTP)',
                'No Handphone',
                'Nomor Serdos',
                'Jabatan Fungsional Akademik (JFA)',
                '',
                'Keterangan',
            ],
            [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Jabatan',
                'TMT (Terhitung Mulai Tanggal)',
                '',
            ],
        ];
    }

    public function map($row): array
    {
        $this->rowNumber++;
        $kp = $row->dataKepegawaian;

        $keteranganParts = [];
        if ($kp && !empty($kp->bukti_nama_asli)) {
            $keteranganParts[] = $kp->bukti_nama_asli;
        }
        if ($kp && !empty($kp->keterangan)) {
            $keteranganParts[] = $kp->keterangan;
        }

        return [
            $this->rowNumber,
            $row->nama_lengkap ?: '-',
            $kp ? $kp->formattedTempatTanggalLahir() : '-',
            ($kp && !empty($kp->alamat_rumah)) ? $kp->alamat_rumah : '-',
            ($kp && !empty($kp->nik)) ? (string) $kp->nik : '-',
            $row->no_telepon ?: '-',
            ($kp && !empty($kp->nomor_serdos)) ? (string) $kp->nomor_serdos : '-',
            ($kp && !empty($kp->jfa_jabatan)) ? $kp->jfa_jabatan : '-',
            $kp ? $kp->formattedTmt() : '-',
            !empty($keteranganParts) ? implode(' — ', $keteranganParts) : '-',
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        // Simpan NIK (E), No Handphone (F), dan Nomor Serdos (G) sebagai teks agar 16 digit tidak berubah menjadi eksponensial
        if (in_array($cell->getColumn(), ['E', 'F', 'G'], true) && $cell->getRow() > 2) {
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
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 10],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $rowCount = $sheet->getHighestRow();

                // Merge header 2 baris sesuai format tabel kepegawaian
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'J'] as $col) {
                    $sheet->mergeCells("{$col}1:{$col}2");
                }
                $sheet->mergeCells('H1:I1');

                foreach (range('A', 'J') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                $sheet->getRowDimension(1)->setRowHeight(26);
                $sheet->getRowDimension(2)->setRowHeight(24);
                for ($r = 3; $r <= $rowCount; $r++) {
                    $sheet->getRowDimension($r)->setRowHeight(22);
                }

                $sheet->getStyle('A1:J2')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => '9ACBD0'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF334155'],
                        ],
                    ],
                ]);

                if ($rowCount >= 3) {
                    $sheet->getStyle("A3:J{$rowCount}")->applyFromArray([
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['argb' => 'FFCBD5E1'],
                            ],
                        ],
                    ]);

                    $sheet->getStyle("A3:A{$rowCount}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
