<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Models\Dosen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithDrawings;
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
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DataKepegawaianExport extends DefaultValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithEvents,
    WithCustomValueBinder,
    WithDrawings
{
    use AppliesDashboardExcelTheme;

    protected string $keyword;
    protected string $status;
    protected int $rowNumber = 0;
    protected ?Collection $cachedRows = null;
    /** @var array<int, bool> */
    protected array $rowsWithPhoto = [];

    public function __construct(string $keyword = '', string $status = 'semua')
    {
        $this->keyword = trim($keyword);
        $this->status = trim($status) ?: 'semua';
    }

    public function collection()
    {
        if ($this->cachedRows !== null) {
            return $this->cachedRows;
        }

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

        $this->cachedRows = $rows->values();

        return $this->cachedRows;
    }

    public function headings(): array
    {
        return [
            [
                'No',
                'Foto',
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
                '',
                'Jabatan',
                'TMT (Terhitung Mulai Tanggal)',
                '',
            ],
        ];
    }

    protected function sanitizeExcelFormula(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text === '' || $text === '-') {
            return $text === '' ? '-' : $text;
        }

        // Cegah Excel Formula Injection (E-01): awalan spasi, tab, CR, LF diikuti =, +, -, @, atau karakter kontrol
        if (preg_match('/^[\s\t\r\n]*[=+\-@\t\r\n]/', $text) === 1) {
            return "'" . $text;
        }

        return $text;
    }

    protected function resolveValidFotoFullPath(?string $fotoPath): ?string
    {
        if (empty($fotoPath) || !Storage::disk('local')->exists($fotoPath)) {
            return null;
        }

        $fullPath = Storage::disk('local')->path($fotoPath);
        if (!is_file($fullPath) || @getimagesize($fullPath) === false) {
            return null;
        }

        return $fullPath;
    }

    public function map($row): array
    {
        $this->rowNumber++;
        $kp = $row->dataKepegawaian;
        $hasValidFoto = $kp && $this->resolveValidFotoFullPath($kp->foto_path) !== null;

        $keteranganParts = [];
        if ($kp && !empty($kp->bukti_nama_asli)) {
            $keteranganParts[] = $kp->bukti_nama_asli;
        }
        if ($kp && !empty($kp->keterangan)) {
            $keteranganParts[] = $kp->keterangan;
        }

        return [
            $this->rowNumber,
            $hasValidFoto ? '' : '-',
            $this->sanitizeExcelFormula($row->nama_lengkap ?: '-'),
            $this->sanitizeExcelFormula($kp ? $kp->formattedTempatTanggalLahir() : '-'),
            $this->sanitizeExcelFormula(($kp && !empty($kp->alamat_rumah)) ? $kp->alamat_rumah : '-'),
            ($kp && !empty($kp->nik)) ? (string) $kp->nik : '-',
            $row->no_telepon ?: '-',
            $this->sanitizeExcelFormula(($kp && !empty($kp->nomor_serdos)) ? (string) $kp->nomor_serdos : '-'),
            $this->sanitizeExcelFormula(($kp && !empty($kp->jfa_jabatan)) ? $kp->jfa_jabatan : '-'),
            $kp ? $kp->formattedTmt() : '-',
            $this->sanitizeExcelFormula(!empty($keteranganParts) ? implode(' — ', $keteranganParts) : '-'),
        ];
    }

    public function drawings(): array
    {
        $drawings = [];
        $this->rowsWithPhoto = [];
        $rows = $this->collection();

        foreach ($rows as $index => $dosen) {
            // drawings() dieksekusi sebelum AfterSheet menyisipkan 3 baris banner (insertNewRowBefore(1, 3)).
            // Anchor pra-sisipan = $index + 3 (setelah 2 baris header) -> otomatis tergeser tepat ke Row $index + 6.
            $preShiftRow = $index + 3;
            $finalExcelRow = $preShiftRow + 3;
            $fullPath = $this->resolveValidFotoFullPath($dosen->dataKepegawaian?->foto_path);
            if ($fullPath === null) {
                continue;
            }

            $drawing = new Drawing();
            $drawing->setName('Foto ' . ($dosen->nama_lengkap ?: 'Dosen'));
            $drawing->setDescription('Pas Foto Kepegawaian');
            $drawing->setPath($fullPath);
            $drawing->setResizeProportional(true);
            $drawing->setWidthAndHeight(68, 82);
            $drawing->setCoordinates("B{$preShiftRow}");
            $drawing->setOffsetX(16);
            $drawing->setOffsetY(5);

            $drawings[] = $drawing;
            $this->rowsWithPhoto[$finalExcelRow] = true;
        }

        return $drawings;
    }

    public function bindValue(Cell $cell, $value)
    {
        // Paksa seluruh kolom data teks & numerik ID (B-K) sebagai TYPE_STRING agar bebas formula injection
        // serta menjaga NIK (F), No Handphone (G), dan Nomor Serdos (H) tidak berubah menjadi eksponensial
        if (in_array($cell->getColumn(), ['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'], true) && $cell->getRow() > 2) {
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

                $subtitleParts = ['Data Kepegawaian Dosen'];
                if ($this->status === 'lengkap') {
                    $subtitleParts[] = 'Status: Lengkap';
                } elseif ($this->status === 'belum_lengkap') {
                    $subtitleParts[] = 'Status: Tidak Lengkap';
                }
                if ($this->keyword !== '') {
                    $subtitleParts[] = 'Filter: "' . $this->keyword . '"';
                }

                $this->applyDashboardExcelTheme(
                    $sheet,
                    'DATA KEPEGAWAIAN DOSEN',
                    implode('  |  ', $subtitleParts),
                    [
                        'header_rows' => 2,
                        'center_columns' => ['A', 'B', 'F', 'G', 'J'],
                        'fixed_widths' => ['B' => 14],
                        'row_height_resolver' => fn (int $excelRow) => isset($this->rowsWithPhoto[$excelRow]) ? 68 : 24,
                    ]
                );

                // Merge header 2 baris (Row 4 & Row 5 setelah sisipan banner 3 baris)
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'K'] as $col) {
                    $sheet->mergeCells("{$col}4:{$col}5");
                }
                $sheet->mergeCells('I4:J4');
            },
        ];
    }
}
