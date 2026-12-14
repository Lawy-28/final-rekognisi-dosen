@props([
    'fields' => collect(),
    'values' => collect(),
    'mode' => 'create', // create | edit | preview
    'disabled' => false,
])

@if ($fields->isNotEmpty())
    <div id="dynamicCustomFieldsContainer" class="space-y-4">
        <input type="hidden" name="custom_fields_present" value="1" class="dynamic-custom-marker">

        @foreach ($fields as $field)
            @php
                $fieldKey = $field->field_key;
                $inputId = 'custom_field_' . $fieldKey;
                $stored = $values->get($fieldKey);
                $rawVal = $stored ? $stored->parsedValue() : ($field->field_type === 'checkbox' ? [] : '');
                $options = is_array($field->options) ? $field->options : [];
                $baseClass = ($disabled ? 'cursor-not-allowed opacity-50 ' : '') . 'bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5';
            @endphp

            <div class="dynamic-field-wrapper" data-field-key="{{ $fieldKey }}" data-field-type="{{ $field->field_type }}" data-required="{{ $field->is_required ? '1' : '0' }}">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; gap: 8px;">
                    <label for="{{ $inputId }}" class="block text-sm font-medium text-gray-900" style="margin: 0;">
                        {{ $field->label }}
                        @if ($field->is_required)
                            <span class="text-red-500">*</span>
                        @else
                            <span class="text-xs font-normal text-gray-500">(Opsional)</span>
                        @endif
                    </label>
                    @if ($field->field_type === 'url' && $mode === 'edit' && is_string($rawVal) && preg_match('/^https?:\/\//i', $rawVal))
                        <a href="{{ $rawVal }}" target="_blank" rel="noopener noreferrer"
                            style="font-size: 12px; font-weight: 600; color: #006A71; text-decoration: none;">
                            Buka Link ↗
                        </a>
                    @endif
                </div>

                @if ($field->field_type === 'textarea')
                    <textarea id="{{ $inputId }}"
                        name="custom_fields[{{ $fieldKey }}]"
                        data-custom-field="{{ $fieldKey }}"
                        data-custom-type="textarea"
                        class="{{ $baseClass }} h-28 resize-none"
                        placeholder="{{ $field->placeholder ?? '' }}"
                        {{ $field->is_required ? 'required' : '' }}
                        {{ $disabled ? 'disabled' : '' }}>{{ is_string($rawVal) ? $rawVal : '' }}</textarea>

                @elseif ($field->field_type === 'select')
                    <select id="{{ $inputId }}"
                        name="custom_fields[{{ $fieldKey }}]"
                        data-custom-field="{{ $fieldKey }}"
                        data-custom-type="select"
                        class="{{ $baseClass }}"
                        {{ $field->is_required ? 'required' : '' }}
                        {{ $disabled ? 'disabled' : '' }}>
                        <option value="">{{ $field->placeholder ?: '-- Pilih ' . $field->label . ' --' }}</option>
                        @foreach ($options as $opt)
                            <option value="{{ $opt }}" {{ (string) $rawVal === (string) $opt ? 'selected' : '' }}>
                                {{ $opt }}
                            </option>
                        @endforeach
                    </select>

                @elseif ($field->field_type === 'radio')
                    <div class="flex flex-wrap gap-4 p-2.5 bg-gray-50 border border-gray-300 rounded-lg">
                        @foreach ($options as $idx => $opt)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-800 {{ $disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                <input type="radio"
                                    id="{{ $inputId }}_{{ $idx }}"
                                    name="custom_fields[{{ $fieldKey }}]"
                                    data-custom-field="{{ $fieldKey }}"
                                    data-custom-type="radio"
                                    value="{{ $opt }}"
                                    {{ (string) $rawVal === (string) $opt ? 'checked' : '' }}
                                    {{ $disabled ? 'disabled' : '' }}
                                    style="accent-color: #006A71;" />
                                <span>{{ $opt }}</span>
                            </label>
                        @endforeach
                    </div>

                @elseif ($field->field_type === 'checkbox')
                    @php
                        $checkedList = is_array($rawVal) ? $rawVal : [];
                    @endphp
                    <div class="flex flex-wrap gap-4 p-2.5 bg-gray-50 border border-gray-300 rounded-lg">
                        @foreach ($options as $idx => $opt)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-800 {{ $disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                <input type="checkbox"
                                    id="{{ $inputId }}_{{ $idx }}"
                                    name="custom_fields[{{ $fieldKey }}][]"
                                    data-custom-field="{{ $fieldKey }}"
                                    data-custom-type="checkbox"
                                    value="{{ $opt }}"
                                    {{ in_array($opt, $checkedList, true) ? 'checked' : '' }}
                                    {{ $disabled ? 'disabled' : '' }}
                                    style="accent-color: #006A71;" />
                                <span>{{ $opt }}</span>
                            </label>
                        @endforeach
                    </div>

                @elseif ($field->field_type === 'year')
                    @php
                        $enforceHtmlYearBounds = true;
                        if ($mode === 'edit' && (is_string($rawVal) || is_numeric($rawVal)) && trim((string) $rawVal) !== '') {
                            $storedYearStr = trim((string) $rawVal);
                            if (preg_match('/^\d{4}$/', $storedYearStr) && ((int) $storedYearStr < 2000 || (int) $storedYearStr > 2099)) {
                                $enforceHtmlYearBounds = false;
                            }
                        }
                    @endphp
                    <input type="number"
                        inputmode="numeric"
                        id="{{ $inputId }}"
                        name="custom_fields[{{ $fieldKey }}]"
                        data-custom-field="{{ $fieldKey }}"
                        data-custom-type="year"
                        @if ($enforceHtmlYearBounds) min="2000" max="2099" @endif
                        step="1"
                        value="{{ is_string($rawVal) || is_numeric($rawVal) ? $rawVal : '' }}"
                        class="{{ $baseClass }}"
                        placeholder="{{ $field->placeholder ?: '2026' }}"
                        {{ $field->is_required ? 'required' : '' }}
                        {{ $disabled ? 'disabled' : '' }} />

                @else
                    @php
                        $htmlType = in_array($field->field_type, ['number', 'date', 'url'], true) ? $field->field_type : 'text';
                    @endphp
                    <input type="{{ $htmlType }}"
                        id="{{ $inputId }}"
                        name="custom_fields[{{ $fieldKey }}]"
                        data-custom-field="{{ $fieldKey }}"
                        data-custom-type="{{ $htmlType }}"
                        value="{{ is_string($rawVal) ? $rawVal : '' }}"
                        class="{{ $baseClass }}"
                        placeholder="{{ $field->placeholder ?? '' }}"
                        {{ $field->is_required ? 'required' : '' }}
                        {{ $disabled ? 'disabled' : '' }} />
                @endif

                @if (!empty($field->help_text))
                    <p class="text-xs text-gray-500 mt-1">{{ $field->help_text }}</p>
                @endif
                <p id="help_custom_{{ $fieldKey }}" class="help is-hidden text-xs mt-1 text-red-400"></p>
            </div>
        @endforeach
    </div>
@endif

@once
<script>
    window.appendDynamicCustomFieldsToFormData = function(formData, containerSelector) {
        const scope = containerSelector ? $(containerSelector) : $('#dynamicCustomFieldsContainer');
        if (!scope.length) return formData;
        formData.append('custom_fields_present', '1');
        let handled = {};
        scope.find('[data-custom-field]').each(function() {
            const key = $(this).data('custom-field');
            const type = $(this).data('custom-type');
            if (type === 'checkbox') {
                if ($(this).is(':checked')) {
                    formData.append(`custom_fields[${key}][]`, $(this).val());
                }
            } else if (type === 'radio') {
                if ($(this).is(':checked')) {
                    formData.append(`custom_fields[${key}]`, $(this).val());
                }
            } else if (!handled[key]) {
                handled[key] = true;
                formData.append(`custom_fields[${key}]`, $(this).val() ?? '');
            }
        });
        return formData;
    };

    window.collectDynamicCustomFieldsObject = function(containerSelector) {
        const scope = containerSelector ? $(containerSelector) : $('#dynamicCustomFieldsContainer');
        const customFields = {};
        const checkboxKeys = {};
        if (!scope.length) return customFields;
        scope.find('[data-custom-field]').each(function() {
            const key = $(this).data('custom-field');
            const type = $(this).data('custom-type');
            if (type === 'checkbox') {
                if (!checkboxKeys[key]) {
                    checkboxKeys[key] = true;
                    customFields[key] = [];
                }
                if ($(this).is(':checked')) {
                    customFields[key].push($(this).val());
                }
            } else if (type === 'radio') {
                if ($(this).is(':checked')) {
                    customFields[key] = $(this).val();
                } else if (!(key in customFields)) {
                    customFields[key] = '';
                }
            } else {
                customFields[key] = $(this).val() ?? '';
            }
        });
        return customFields;
    };
</script>
@endonce
