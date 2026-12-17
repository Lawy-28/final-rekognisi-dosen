@props(['status' => 'claimed', 'note' => null])

@php
    $meta = \App\Services\KolaboratorClaimService::statusBadgeMeta($status);
@endphp

<span class="kolaborator-claim-badge"
      data-claim-status="{{ $meta['status'] }}"
      @if (!empty($note)) title="Alasan: {{ $note }}" @endif
      style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 9999px; font-size: 10.5px; font-weight: 600; line-height: 1.35; background-color: {{ $meta['bg'] }}; color: {{ $meta['color'] }}; border: 1px solid {{ $meta['border'] }}; white-space: nowrap;">
    {{ $meta['label'] }}
</span>
