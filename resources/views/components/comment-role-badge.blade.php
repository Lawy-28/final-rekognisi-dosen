@props(['user' => null])

@if ($user instanceof \App\Models\User)
<span title="Peran pengguna saat ini"
    style="display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 6px; background-color: #E6F4F4; color: #006A71; font-size: 11px; font-weight: 500; line-height: 1.25; border: 1px solid #BFE3E4; white-space: nowrap; max-width: 100%;">
    {{ $user->roleLabel() }}
</span>
@endif
