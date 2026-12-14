<?php

namespace App\Exports;

use App\Exports\Concerns\AppliesDashboardExcelTheme;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Support\ExcelFormulaSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DynamicRekognisiExport implements FromQuery, WithCustomChunkSize, WithHeadings, WithMapping, WithStyles, WithEvents
{
    use AppliesDashboardExcelTheme;

    /** @var Collection<int, FormField> */
    private Collection $fields;

    private int $rowNumber = 0;

    /**
     * @param  Builder<DynamicRekognisiSubmission>  $query
     */
    public function __construct(
        private readonly FormDefinition $definition,
        private readonly Builder $query,
    ) {
        $this->fields = $definition->fields()
            ->reorder()
            ->leftJoin('form_sections', 'form_fields.form_section_id', '=', 'form_sections.id')
            ->where('form_fields.is_active', true)
            ->orderByRaw('COALESCE(form_sections.sort_order, 999999) ASC')
            ->orderBy('form_fields.sort_order')
            ->orderBy('form_fields.id')
            ->select('form_fields.*')
            ->get();
    }

    /**
     * @return Builder<DynamicRekognisiSubmission>
     */
    public function query(): Builder
    {
        return (clone $this->query)
            ->with(['fieldValues', 'files'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function chunkSize(): int
    {
        return 200;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        $headers = ['No', 'Nama Dosen'];

        foreach ($this->fields as $field) {
            $headers[] = (string) $field->label;
        }

        $headers[] = 'Tahun';
        $headers[] = 'Status';
        $headers[] = 'Lampiran Bukti Umum';

        return ExcelFormulaSanitizer::sanitizeRow($headers);
    }

    /**
     * @param  DynamicRekognisiSubmission  $row
     * @return array<int, mixed>
     */
    public function map($row): array
    {
        $this->rowNumber++;

        $valuesByFieldId = $row->fieldValues->keyBy('form_field_id');

        /** @var array<int, list<string>> $filesByFieldId */
        $filesByFieldId = [];
        /** @var list<string> $generalEvidenceNames */
        $generalEvidenceNames = [];

        foreach ($row->files as $file) {
            if (! $file instanceof DynamicRekognisiFile) {
                continue;
            }

            // Hanya tampilkan nama file aman (basename nama_file), JANGAN pernah ekspos file_path internal
            $safeName = trim(basename((string) $file->nama_file));
            if ($safeName === '') {
                continue;
            }

            if ($file->form_field_id === null) {
                $generalEvidenceNames[] = $safeName;
            } else {
                $filesByFieldId[(int) $file->form_field_id][] = $safeName;
            }
        }

        $mapped = [
            $this->rowNumber,
            $row->nama_dosen ?: '-',
        ];

        foreach ($this->fields as $field) {
            $fieldId = (int) $field->id;
            $fieldType = (string) $field->field_type;

            if ($fieldType === 'file') {
                $names = $filesByFieldId[$fieldId] ?? [];
                $mapped[] = count($names) > 0 ? implode('; ', $names) : '-';
                continue;
            }

            $valueModel = $valuesByFieldId->get($fieldId);
            $rawValue = $valueModel?->value;

            $mapped[] = $this->formatFieldValue($fieldType, $rawValue);
        }

        $mapped[] = $row->event_year !== null ? (int) $row->event_year : '-';
        $mapped[] = $row->status ?: '-';
        $mapped[] = count($generalEvidenceNames) > 0 ? implode('; ', $generalEvidenceNames) : '-';

        return ExcelFormulaSanitizer::sanitizeRow($mapped);
    }

    private function formatFieldValue(string $fieldType, mixed $rawValue): mixed
    {
        if ($rawValue === null) {
            return '-';
        }

        $str = trim((string) $rawValue);
        if ($str === '') {
            return '-';
        }

        if ($fieldType === 'checkbox') {
            $decoded = json_decode($str, true);
            if (is_array($decoded)) {
                $clean = array_values(array_filter(
                    array_map(static fn ($item): string => trim((string) $item), $decoded),
                    static fn (string $item): bool => $item !== ''
                ));

                return count($clean) > 0 ? implode(', ', $clean) : '-';
            }

            return $str;
        }

        if ($fieldType === 'year') {
            return preg_match('/^\d{4}$/', $str) === 1 ? (int) $str : $str;
        }

        if ($fieldType === 'number') {
            if (is_numeric($str)) {
                return str_contains($str, '.') ? (float) $str : (int) $str;
            }

            return $str;
        }

        if ($fieldType === 'date') {
            return $str;
        }

        return $str;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $totalColumns = 2 + $this->fields->count() + 3;
                $yearCol = Coordinate::stringFromColumnIndex($totalColumns - 2);
                $statusCol = Coordinate::stringFromColumnIndex($totalColumns - 1);

                $this->applyDashboardExcelTheme(
                    $event->sheet->getDelegate(),
                    'DATA ' . mb_strtoupper((string) $this->definition->name) . ' DOSEN',
                    'Rekapitulasi ' . (string) $this->definition->name,
                    ['center_columns' => ['A', $yearCol, $statusCol]]
                );
            },
        ];
    }
}
