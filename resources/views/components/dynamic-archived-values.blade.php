@props([
    'archivedValues' => collect(),
])

@if ($archivedValues->isNotEmpty())
    <div class="pt-4 border-t border-gray-200 mt-4">
        <h2 class="text-sm font-semibold text-gray-600 mb-3">Data Historis (Field Arsip)</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($archivedValues as $archVal)
                <div style="padding: 10px 12px; border-radius: 10px; background: #F8FAFC; border: 1px solid #E2E8F0;">
                    <div style="font-size: 11px; font-weight: 600; color: #64748B;">{{ $archVal->field->label }}</div>
                    <div style="font-size: 13px; color: #1E293B; margin-top: 2px;">{{ $archVal->displayValue() }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endif
