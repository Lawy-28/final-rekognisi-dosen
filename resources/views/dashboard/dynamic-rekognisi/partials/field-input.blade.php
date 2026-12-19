@php
    $fieldKey = $field->field_key;
    $inputId = 'dyn_field_' . $fieldKey;
    $storedModel = $storedValues->get($fieldKey);
    $storedVal = $storedModel ? $storedModel->parsedValue() : ($field->field_type === 'checkbox' ? [] : '');
    $hasOldInput = session()->hasOldInput();
    $emptyFallback = $field->field_type === 'checkbox' ? [] : '';
    $currentVal = $hasOldInput
        ? old('custom_fields.' . $fieldKey, $emptyFallback)
        : $storedVal;
    $activeOptions = is_array($field->options) ? array_values($field->options) : [];

    // L2 & M1: Pada mode edit, pertahankan nilai opsi historis yang sudah dihapus dari opsi aktif
    $historicalOptions = [];
    if ($mode === 'edit' && in_array($field->field_type, ['select', 'radio', 'checkbox'], true)) {
        if ($field->field_type === 'checkbox' && is_array($storedVal)) {
            foreach ($storedVal as $optVal) {
                if ((string) $optVal !== '' && !in_array((string) $optVal, $activeOptions, true)) {
                    $historicalOptions[] = (string) $optVal;
                }
            }
        } elseif (is_string($storedVal) && $storedVal !== '' && !in_array($storedVal, $activeOptions, true)) {
            $historicalOptions[] = $storedVal;
        }
    }

    $baseClass = 'bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#006A71] block w-full p-2.5';
    $isRelaxedOnEdit = $mode === 'edit' && in_array($fieldKey, $relaxedRequiredKeys ?? [], true);
@endphp

<div class="space-y-1.5" data-dynamic-field-key="{{ $fieldKey }}" data-dynamic-field-type="{{ $field->field_type }}">
    <label for="{{ $inputId }}" class="block text-sm font-medium text-gray-800">
        {{ $field->label }}
        @if ($field->is_required && !$isRelaxedOnEdit)
            <span class="text-red-500">*</span>
        @elseif ($isRelaxedOnEdit)
            <span class="text-xs font-normal text-gray-500">(Opsional untuk data lama)</span>
        @else
            <span class="text-xs font-normal text-gray-500">(Opsional)</span>
        @endif
    </label>

    @if ($field->field_type === 'textarea')
        <textarea id="{{ $inputId }}"
            name="custom_fields[{{ $fieldKey }}]"
            rows="4"
            placeholder="{{ $field->placeholder ?? '' }}"
            class="{{ $baseClass }}">{{ is_string($currentVal) ? $currentVal : '' }}</textarea>

    @elseif ($field->field_type === 'select')
        <select id="{{ $inputId }}"
            name="custom_fields[{{ $fieldKey }}]"
            class="{{ $baseClass }}">
            <option value="">{{ $field->placeholder ?: '-- Pilih ' . $field->label . ' --' }}</option>
            @foreach ($activeOptions as $opt)
                <option value="{{ $opt }}" {{ (string) $currentVal === (string) $opt ? 'selected' : '' }}>
                    {{ $opt }}
                </option>
            @endforeach
            @foreach ($historicalOptions as $histOpt)
                <option value="{{ $histOpt }}" {{ (string) $currentVal === (string) $histOpt ? 'selected' : '' }}>
                    {{ $histOpt }} (Opsi Historis)
                </option>
            @endforeach
        </select>

    @elseif ($field->field_type === 'radio')
        <div class="flex flex-wrap gap-4 p-3 bg-gray-50 border border-gray-300 rounded-lg">
            @foreach ($activeOptions as $idx => $opt)
                <label class="inline-flex items-center gap-2 text-sm text-gray-800 cursor-pointer">
                    <input type="radio"
                        id="{{ $inputId }}_{{ $idx }}"
                        name="custom_fields[{{ $fieldKey }}]"
                        value="{{ $opt }}"
                        {{ (string) $currentVal === (string) $opt ? 'checked' : '' }}
                        style="accent-color: #006A71;" />
                    <span>{{ $opt }}</span>
                </label>
            @endforeach
            @foreach ($historicalOptions as $hIdx => $histOpt)
                <label class="inline-flex items-center gap-2 text-sm text-amber-800 cursor-pointer">
                    <input type="radio"
                        id="{{ $inputId }}_hist_{{ $hIdx }}"
                        name="custom_fields[{{ $fieldKey }}]"
                        value="{{ $histOpt }}"
                        {{ (string) $currentVal === (string) $histOpt ? 'checked' : '' }}
                        style="accent-color: #D97706;" />
                    <span>{{ $histOpt }} <em class="text-xs">(Opsi Historis)</em></span>
                </label>
            @endforeach
        </div>

    @elseif ($field->field_type === 'checkbox')
        @php
            $checkedValues = is_array($currentVal) ? array_map('strval', $currentVal) : [];
        @endphp
        <div class="flex flex-wrap gap-4 p-3 bg-gray-50 border border-gray-300 rounded-lg">
            @foreach ($activeOptions as $idx => $opt)
                <label class="inline-flex items-center gap-2 text-sm text-gray-800 cursor-pointer">
                    <input type="checkbox"
                        id="{{ $inputId }}_{{ $idx }}"
                        name="custom_fields[{{ $fieldKey }}][]"
                        value="{{ $opt }}"
                        {{ in_array((string) $opt, $checkedValues, true) ? 'checked' : '' }}
                        style="accent-color: #006A71;" />
                    <span>{{ $opt }}</span>
                </label>
            @endforeach
            @foreach ($historicalOptions as $hIdx => $histOpt)
                <label class="inline-flex items-center gap-2 text-sm text-amber-800 cursor-pointer">
                    <input type="checkbox"
                        id="{{ $inputId }}_hist_{{ $hIdx }}"
                        name="custom_fields[{{ $fieldKey }}][]"
                        value="{{ $histOpt }}"
                        {{ in_array((string) $histOpt, $checkedValues, true) ? 'checked' : '' }}
                        style="accent-color: #D97706;" />
                    <span>{{ $histOpt }} <em class="text-xs">(Opsi Historis)</em></span>
                </label>
            @endforeach
        </div>

    @elseif ($field->field_type === 'year')
        @php
            $enforceHtmlYearBounds = true;
            if ($mode === 'edit' && (is_string($storedVal) || is_numeric($storedVal)) && trim((string) $storedVal) !== '') {
                $storedYearStr = trim((string) $storedVal);
                if (preg_match('/^\d{4}$/', $storedYearStr) && ((int) $storedYearStr < 2000 || (int) $storedYearStr > 2099)) {
                    $enforceHtmlYearBounds = false;
                }
            }
        @endphp
        <input type="number"
            inputmode="numeric"
            id="{{ $inputId }}"
            name="custom_fields[{{ $fieldKey }}]"
            value="{{ is_string($currentVal) || is_numeric($currentVal) ? $currentVal : '' }}"
            placeholder="{{ $field->placeholder ?: '2026' }}"
            step="1"
            @if ($enforceHtmlYearBounds) min="2000" max="2099" @endif
            class="{{ $baseClass }}" />

    @elseif ($field->field_type === 'file')
        @php
            $fileCfg = \App\Services\DynamicCustomFieldFileService::extractFieldConfig($field);
            $acceptAttr = implode(',', array_map(fn ($e) => '.' . $e, $fileCfg['allowed_extensions']));
            $allowedLabel = strtoupper(implode(', ', $fileCfg['allowed_extensions']));
            $existingFilesForField = ($mode === 'edit' && isset($storedFieldFiles))
                ? ($storedFieldFiles->get($field->id) ?? [])
                : [];
        @endphp

        @if ($mode === 'edit' && !empty($existingFilesForField) && isset($definition, $submission))
            <div class="space-y-2 mb-2">
                <p class="text-xs font-semibold text-gray-600">Dokumen terunggah saat ini ({{ count($existingFilesForField) }} / {{ $fileCfg['max_files'] }}):</p>
                @foreach ($existingFilesForField as $fItem)
                    <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg border border-gray-200 bg-white text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded font-bold bg-[#E6F4F4] text-[#006A71]">{{ $fItem['type_label'] }}</span>
                            <span class="font-medium text-gray-800 truncate">{{ $fItem['nama_file'] }}</span>
                            <span class="text-gray-500">({{ $fItem['size_formatted'] }})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if (!empty($fItem['is_previewable']))
                                <a href="{{ route('dynamic-rekognisi.field-files.preview', ['slug' => $definition->slug, 'submission' => $submission->id, 'field' => $field->id, 'file' => $fItem['id']]) }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="px-2 py-1 rounded bg-teal-50 text-[#006A71] font-semibold hover:bg-teal-100">
                                    Pratinjau
                                </a>
                            @endif
                            <a href="{{ route('dynamic-rekognisi.field-files.download', ['slug' => $definition->slug, 'submission' => $submission->id, 'field' => $field->id, 'file' => $fItem['id']]) }}"
                                class="px-2 py-1 rounded bg-gray-100 text-gray-700 font-semibold hover:bg-gray-200">
                                Unduh
                            </a>
                            @php
                                $oldDeleteIds = array_map('strval', (array) old('delete_custom_field_files.' . $fieldKey, []));
                            @endphp
                            <label class="inline-flex items-center gap-1 text-red-600 cursor-pointer">
                                <input type="checkbox" name="delete_custom_field_files[{{ $fieldKey }}][]" value="{{ $fItem['id'] }}"
                                    @checked(in_array((string) $fItem['id'], $oldDeleteIds, true))
                                    style="accent-color: #DC2626;">
                                <span>Hapus</span>
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <input type="file"
            id="{{ $inputId }}"
            name="custom_field_files[{{ $fieldKey }}][]"
            accept="{{ $acceptAttr }}"
            @if ($fileCfg['max_files'] > 1) multiple @endif
            class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 p-2 focus:outline-none focus:border-[#006A71]" />
        <p class="text-xs text-gray-500">
            Format: <strong>{{ $allowedLabel }}</strong> · Maks {{ $fileCfg['max_size_mb'] }} MB/file · Maks {{ $fileCfg['max_files'] }} file.
            @if ($mode === 'edit' && $fileCfg['max_files'] === 1 && !empty($existingFilesForField))
                Mengunggah file baru akan menggantikan dokumen lama setelah unggahan berhasil.
            @endif
        </p>

    @else
        @php
            $htmlType = in_array($field->field_type, ['number', 'date', 'url'], true) ? $field->field_type : 'text';
            // N1: Pada mode edit, jika tanggal historis tersimpan berada di luar 2000-01-01..2099-12-31,
            // jangan pasang atribut HTML min/max agar browser tidak memblokir pengiriman nilai historis yang tidak diubah.
            $enforceHtmlDateBounds = true;
            if ($htmlType === 'date' && $mode === 'edit' && is_string($storedVal) && trim($storedVal) !== '') {
                $storedDateStr = trim($storedVal);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $storedDateStr) && ($storedDateStr < '2000-01-01' || $storedDateStr > '2099-12-31')) {
                    $enforceHtmlDateBounds = false;
                }
            }
        @endphp
        <input type="{{ $htmlType }}"
            id="{{ $inputId }}"
            name="custom_fields[{{ $fieldKey }}]"
            value="{{ is_string($currentVal) || is_numeric($currentVal) ? $currentVal : '' }}"
            placeholder="{{ $field->placeholder ?? '' }}"
            @if ($htmlType === 'number') step="any" @endif
            @if ($htmlType === 'date' && $enforceHtmlDateBounds) min="2000-01-01" max="2099-12-31" @endif
            class="{{ $baseClass }}" />
    @endif

    @if (!empty($field->help_text))
        <p class="text-xs text-gray-500">{{ $field->help_text }}</p>
    @endif

    @error('custom_fields.' . $fieldKey)
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('custom_fields.' . $fieldKey . '.*')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('custom_field_files.' . $fieldKey)
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('custom_field_files.' . $fieldKey . '.*')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
