@props([
    'foto' => null,
    'nama' => 'Pengguna',
])

@php
    $displayName = trim((string) ($nama ?? ''));
    if ($displayName === '') {
        $displayName = 'Pengguna';
    }

    $initials = \App\Models\User::initialsFromName($displayName);
    $rawFoto = trim((string) ($foto ?? ''));
    $isExternalUrl = $rawFoto !== '' && preg_match('/^https?:\/\//i', $rawFoto) === 1;
    $hasValidPhoto = $rawFoto !== '' && ($isExternalUrl || is_file(public_path(ltrim($rawFoto, '/'))));
    $photoUrl = $isExternalUrl ? $rawFoto : ($hasValidPhoto ? asset(ltrim($rawFoto, '/')) : null);
@endphp

@if ($hasValidPhoto && $photoUrl)
    <img src="{{ $photoUrl }}" alt="{{ $displayName }}"
        style="width: 2.5rem; height: 2.5rem; min-width: 2.5rem; min-height: 2.5rem; flex-shrink: 0;"
        class="w-10 h-10 shrink-0 rounded-full border-2 border-[#006A71] object-cover"
        onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.style.display='flex'; }" />
    <div style="display: none; background-color: #CBD5E1; width: 2.5rem; height: 2.5rem; min-width: 2.5rem; min-height: 2.5rem; flex-shrink: 0;"
        class="w-10 h-10 shrink-0 rounded-full border-2 border-[#006A71] bg-[#CBD5E1] overflow-hidden items-center justify-center"
        aria-label="{{ $displayName }}">
        <span style="font-size: 13px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569; user-select: none;">{{ $initials }}</span>
    </div>
@else
    <div style="background-color: #CBD5E1; width: 2.5rem; height: 2.5rem; min-width: 2.5rem; min-height: 2.5rem; flex-shrink: 0;"
        class="w-10 h-10 shrink-0 rounded-full border-2 border-[#006A71] bg-[#CBD5E1] overflow-hidden flex items-center justify-center"
        aria-label="{{ $displayName }}">
        <span style="font-size: 13px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569; user-select: none;">{{ $initials }}</span>
    </div>
@endif
