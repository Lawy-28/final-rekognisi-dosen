@props(['title' => 'Dashboard', 'description' => 'Pantau dan kelola data dosen secara efisien'])

<style>
    .nav-profile-chevron {
        transition: transform 0.2s ease;
        transform: rotate(0deg);
    }
    .nav-profile-trigger:focus .nav-profile-chevron {
        transform: rotate(90deg);
    }
    @media (prefers-reduced-motion: reduce) {
        .nav-profile-chevron {
            transition: none !important;
        }
    }
    @media (max-width: 639.98px) {
        #notifDropdown {
            right: -5.5rem !important;
            width: calc(100vw - 3rem) !important;
            max-width: 23.75rem !important;
        }
    }
</style>

<script>
    function readNotification(id, url) {
        $.ajax({
            url: "{{ route('read.notifikasi') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                id: id
            },
            success: function (response) {
                window.location.href = "/" + url;
            },
            error: function (xhr, status, error) {
                console.log("Terjadi kesalahan saat menandai notifikasi sebagai dibaca.");
            }
        });
    }

    function markAllNotificationsRead() {
        const btn = document.getElementById('markAllReadBtn');
        if (btn) btn.disabled = true;

        $.ajax({
            url: "{{ route('read.all.notifikasi') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function () {
                const badge = document.getElementById('notifBadge');
                if (badge) badge.textContent = '0';

                if (btn) btn.style.display = 'none';
                const markFooter = document.getElementById('markAllReadFooter');
                if (markFooter) markFooter.style.display = 'none';

                document.querySelectorAll('#notifDropdown li.notif-item').forEach(function (li) {
                    li.classList.add('bg-gray-100');
                });
            },
            error: function () {
                if (btn) btn.disabled = false;
                console.log("Terjadi kesalahan saat menandai semua notifikasi sebagai dibaca.");
            }
        });
    }
</script>
<!-- Navbar -->
<div class="flex items-center justify-between gap-3 mb-6">
    <div class="min-w-0 pr-2">
        <h1 class="text-2xl font-semibold text-gray-800">{{ $title }}</h1>
        <p class="text-sm text-gray-600">{{ $description }}</p>
    </div>

    <div class="flex items-center justify-end space-x-4 sm:space-x-6 shrink-0" style="flex-shrink: 0;">
        <!-- Notifiaction Dropdown Component -->
        <div class="relative mt-2">
            <!-- Notification Button -->
            <button id="notifButton" class="relative peer">
                <!-- Bell Icon -->
                <svg class="w-10 h-10 text-[#006A71]" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                    height="24" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M17.133 12.632v-1.8a5.406 5.406 0 0 0-4.154-5.262.955.955 0 0 0 .021-.106V3.1a1 1 0 0 0-2 0v2.364a.955.955 0 0 0 .021.106 5.406 5.406 0 0 0-4.154 5.262v1.8C6.867 15.018 5 15.614 5 16.807 5 17.4 5 18 5.538 18h12.924C19 18 19 17.4 19 16.807c0-1.193-1.867-1.789-1.867-4.175ZM8.823 19a3.453 3.453 0 0 0 6.354 0H8.823Z" />
                </svg>

                <!-- Notification Badge -->
                <span id="notifBadge"
                    class="absolute -top-1 -right-1 bg-red-600 text-white text-xs px-1.5 py-0.5 rounded-full">{{ $unreadCount }}</span>
            </button>

            <!-- Dropdown Notification -->
            <div id="notifDropdown"
                class="absolute right-0 mt-2 w-95 bg-white rounded-xl shadow-lg border border-gray-100 opacity-0 scale-95 peer-focus:opacity-100 peer-focus:scale-100 transition-all duration-300 origin-top-right z-50 invisible peer-focus:visible">
                <div class="flex justify-center border-b border-gray-400">
                    <p class="px-4 py-3 font-semibold text-gray-900">Notifikasi</p>
                </div>

                <ul class="max-h-100 overflow-y-auto">
                    @forelse ($notifikasi as $data)
                        <button type="button" onclick="readNotification('{{ $data->id }}', '{{ $data->url }}')"
                            class="block w-full">
                            <li
                                class="notif-item flex items-start space-x-3 px-4 py-3 text-sm cursor-pointer {{ $data->status === 'read' ? 'bg-gray-100' : 'hover:bg-gray-100' }}">
                                @if(!empty($data->profile_pengirim) && file_exists(public_path($data->profile_pengirim)))
                                    <img src="{{ asset($data->profile_pengirim) }}" alt="User"
                                        class="w-10 h-10 rounded-full object-cover shrink-0">
                                @else
                                    <div style="background-color: #CBD5E1;"
                                        class="w-10 h-10 rounded-full bg-[#CBD5E1] overflow-hidden flex items-center justify-center shrink-0">
                                        <span style="font-size: 13px; font-weight: 700; line-height: 1; letter-spacing: 0.03em; color: #475569; user-select: none;">
                                            {{ \App\Models\User::initialsFromName($data->sender_display_name ?? $data->nama_pengirim ?? 'Pengguna') }}
                                        </span>
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div
                                        style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 4px;">
                                        <p class="font-semibold text-gray-800 text-left"
                                            style="margin: 0; line-height: 1.3;">
                                            {{ $data->sender_display_name ?? $data->nama_pengirim ?? 'Pengguna' }}
                                        </p>
                                        @if (!empty($data->sender_role_badge))
                                            @if (($data->sender_role_type ?? '') === 'penanggung_jawab')
                                                <span
                                                    style="display: inline-flex; align-items: center; padding: 1px 8px; border-radius: 9999px; font-size: 10px; font-weight: 600; line-height: 1.4; background-color: #E6F4F4; color: #006A71; border: 1px solid #48A6A7; white-space: nowrap;">
                                                    {{ $data->sender_role_badge }}
                                                </span>
                                            @elseif (($data->sender_role_type ?? '') === 'tendik')
                                                <span
                                                    style="display: inline-flex; align-items: center; padding: 1px 8px; border-radius: 9999px; font-size: 10px; font-weight: 600; line-height: 1.4; background-color: #FEF3C7; color: #92400E; border: 1px solid #F59E0B; white-space: nowrap;">
                                                    {{ $data->sender_role_badge }}
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                    <p class="text-gray-600 text-left">{{ $data->komentar }}</p>
                                    <div class="flex items-center space-x-4 mt-2">
                                        <span
                                            class="text-gray-600">{{ \Carbon\Carbon::parse($data->created_at)->format('d-m-Y') }}</span>
                                        <span
                                            class="text-gray-600">{{ \Carbon\Carbon::parse($data->created_at)->format('H:i') }}</span>
                                    </div>
                                </div>
                            </li>
                        </button>
                    @empty
                        <li style="padding: 20px 16px; text-align: center; font-size: 13px; color: #64748b;">
                            Belum ada notifikasi.
                        </li>
                    @endforelse

                </ul>

                @php
                    $notifPageUrl = Auth::check() && Auth::user()->isInSuperAdminMode()
                        ? route('super-admin.notifikasi.index')
                        : route('notifikasi.index');
                @endphp
                <div id="notifDropdownFooter" class="border-t border-gray-200"
                    style="padding: 10px 14px; display: flex; flex-direction: column; gap: 8px; background-color: #ffffff; border-bottom-left-radius: 0.75rem; border-bottom-right-radius: 0.75rem;">
                    @if ($unreadCount > 0)
                        <div id="markAllReadFooter" style="display: flex; justify-content: flex-end;">
                            <button type="button" id="markAllReadBtn"
                                onmousedown="event.preventDefault(); markAllNotificationsRead();"
                                style="font-size: 12px; font-weight: 600; color: #006A71; background: transparent; border: none; padding: 2px 0; cursor: pointer;"
                                onmouseover="this.style.textDecoration='underline';"
                                onmouseout="this.style.textDecoration='none';">
                                Tandai sudah dibaca
                            </button>
                        </div>
                    @endif
                    <a href="{{ $notifPageUrl }}" id="viewAllNotificationsBtn"
                        onmousedown="event.preventDefault(); window.location.href = this.href;"
                        style="display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; padding: 8px 12px; border-radius: 8px; font-size: 12.5px; font-weight: 600; color: #006A71; background-color: #E6F4F4; border: 1px solid #C5E4E5; text-decoration: none; transition: background-color 0.15s ease, color 0.15s ease;"
                        onmouseover="this.style.backgroundColor='#006A71'; this.style.color='#FFFFFF';"
                        onmouseout="this.style.backgroundColor='#E6F4F4'; this.style.color='#006A71';">
                        <span>Lihat Semua Notifikasi</span>
                        <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>

        <!-- Profile Dropdown Component -->
        <div class="relative">
            <!-- Profile Button -->
            @php
                $navProfil = Auth::user()->getTableDatabase();
                $navFoto = $navProfil?->foto_profile;
                $navHasFoto = !empty($navFoto) && file_exists(public_path($navFoto));
                $navCanSuperAdmin = Auth::user()->canAccessSuperAdmin();
                $navIsSuperAdminMode = Auth::user()->isInSuperAdminMode();
                $rawNavDisplayName = trim((string) Auth::user()->displayName());
                if ($navIsSuperAdminMode) {
                    $navDisplayName = 'Super Admin';
                } elseif (Auth::user()->role === 'admin' && preg_match('/^admin\s+yarsi$/i', $rawNavDisplayName)) {
                    $navDisplayName = 'Admin FTI';
                } else {
                    $navDisplayName = $rawNavDisplayName;
                }
                $navInitials = \App\Models\User::initialsFromName($navDisplayName);
            @endphp
            <button class="nav-profile-trigger flex items-center space-x-2 peer shrink-0" style="flex-shrink: 0;">
                @if ($navHasFoto)
                    <img src="{{ asset($navFoto) }}" alt="Profile"
                        style="width: 3rem; height: 3rem; min-width: 3rem; min-height: 3rem; flex-shrink: 0;"
                        class="w-12 h-12 shrink-0 rounded-full border-2 border-[#006A71] object-cover" />
                @else
                    <div style="background-color: #CBD5E1; width: 3rem; height: 3rem; min-width: 3rem; min-height: 3rem; flex-shrink: 0;"
                        class="w-12 h-12 shrink-0 rounded-full border-2 border-[#006A71] bg-[#CBD5E1] overflow-hidden flex items-center justify-center">
                        <span style="font-size: 16px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569; user-select: none;">{{ $navInitials }}</span>
                    </div>
                @endif

                <!-- Dropdown Icon (kanan saat tertutup, berputar ke bawah saat terbuka) -->
                <svg class="nav-profile-chevron w-4 h-4 shrink-0 text-[#006A71]" style="flex-shrink: 0;" fill="none"
                    stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>

            <!-- Dropdown Menu -->
            <div style="width: 17rem; min-width: 17rem;"
                class="absolute right-0 bg-white rounded-xl shadow-lg border border-gray-100 opacity-0 scale-95 peer-focus:opacity-100 peer-focus:scale-100 transition-all duration-300 origin-top-right z-50 invisible peer-focus:visible">
                <!-- Account Info Header -->
                <div style="padding: 14px 16px; display: flex; align-items: center; gap: 12px;">
                    @if ($navHasFoto)
                        <img src="{{ asset($navFoto) }}" alt="Profile"
                            style="width: 2.75rem; height: 2.75rem; min-width: 2.75rem; min-height: 2.75rem; border-radius: 9999px; border: 2px solid #006A71; object-fit: cover; flex-shrink: 0;" />
                    @else
                        <div style="background-color: #CBD5E1; width: 2.75rem; height: 2.75rem; min-width: 2.75rem; min-height: 2.75rem; border-radius: 9999px; border: 2px solid #006A71; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <span style="font-size: 15px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569; user-select: none;">{{ $navInitials }}</span>
                        </div>
                    @endif
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-sm font-semibold text-gray-800"
                            style="margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $navDisplayName }}
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            Universitas YARSI
                        </p>
                        <span style="display: inline-block; margin-top: 4px; padding: 1px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; background-color: {{ $navIsSuperAdminMode ? '#0F172A' : '#E6F4F4' }}; color: {{ $navIsSuperAdminMode ? '#FFFFFF' : '#006A71' }};">
                            {{ $navIsSuperAdminMode ? 'Super Admin' : Auth::user()->roleLabel() }}
                        </span>
                    </div>
                </div>

                @if ($navCanSuperAdmin)
                    <div class="border-t border-gray-200"></div>
                    <div style="padding: 8px 10px;">
                        <p style="margin: 0 0 6px 6px; font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em;">
                            Pilih Mode Akses
                        </p>
                        <form id="switchToAdminForm" action="{{ route('account.switch-mode') }}" method="POST" style="margin: 0;">
                            @csrf
                            <input type="hidden" name="mode" value="admin">
                            <button type="button"
                                onmousedown="event.preventDefault(); document.getElementById('switchToAdminForm').submit();"
                                style="width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; border-radius: 8px; border: none; cursor: pointer; font-size: 13px; font-weight: {{ !$navIsSuperAdminMode ? '600' : '500' }}; background-color: {{ !$navIsSuperAdminMode ? '#E6F4F4' : 'transparent' }}; color: {{ !$navIsSuperAdminMode ? '#006A71' : '#334155' }}; transition: background-color 0.15s;"
                                onmouseover="if ({{ $navIsSuperAdminMode ? 'true' : 'false' }}) this.style.backgroundColor='#F1F5F9';"
                                onmouseout="if ({{ $navIsSuperAdminMode ? 'true' : 'false' }}) this.style.backgroundColor='transparent';">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <svg style="width: 18px; height: 18px; color: #006A71; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 1115 0H4.5z" />
                                    </svg>
                                    <span>Admin</span>
                                </span>
                                @if (!$navIsSuperAdminMode)
                                    <span style="font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 9999px; background-color: #006A71; color: #FFFFFF;">
                                        Aktif
                                    </span>
                                @endif
                            </button>
                        </form>
                        <form id="switchToSuperAdminForm" action="{{ route('account.switch-mode') }}" method="POST" style="margin: 4px 0 0 0;">
                            @csrf
                            <input type="hidden" name="mode" value="super_admin">
                            <button type="button"
                                onmousedown="event.preventDefault(); document.getElementById('switchToSuperAdminForm').submit();"
                                style="width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; border-radius: 8px; border: none; cursor: pointer; font-size: 13px; font-weight: {{ $navIsSuperAdminMode ? '600' : '500' }}; background-color: {{ $navIsSuperAdminMode ? '#0F172A' : 'transparent' }}; color: {{ $navIsSuperAdminMode ? '#FFFFFF' : '#334155' }}; transition: background-color 0.15s;"
                                onmouseover="if ({{ !$navIsSuperAdminMode ? 'true' : 'false' }}) this.style.backgroundColor='#F1F5F9';"
                                onmouseout="if ({{ !$navIsSuperAdminMode ? 'true' : 'false' }}) this.style.backgroundColor='transparent';">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <svg style="width: 18px; height: 18px; color: {{ $navIsSuperAdminMode ? '#5EEAD4' : '#0F172A' }}; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                    </svg>
                                    <span>Super Admin</span>
                                </span>
                                @if ($navIsSuperAdminMode)
                                    <span style="font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 9999px; background-color: #14B8A6; color: #0F172A;">
                                        Aktif
                                    </span>
                                @endif
                            </button>
                        </form>
                    </div>
                @endif

                <div class="border-t border-gray-200"></div>
                <ul class="py-1">
                    @if (in_array(Auth::user()->role, ['dosen', 'penanggung_jawab', 'tendik'], true))
                        <li>
                            <a href="/profile"
                                class="flex items-center space-x-2 px-4 py-3 text-sm text-gray-900 hover:bg-gray-100 transition-colors">
                                <!-- Profile Icon -->
                                <svg class="w-5 h-5 text-[#006A71]" fill="none" stroke="currentColor" stroke-width="1.5"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 1115 0H4.5z" />
                                </svg>
                                <span>Profile</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        <button type="button" onmousedown="event.preventDefault(); logout();"
                            class="flex items-center w-full space-x-2 px-4 py-3 text-sm text-gray-900 hover:bg-gray-100 transition-colors">
                            <!-- Logout Icon -->
                            <svg class="w-5 h-5 text-[#E76F51]" fill="none" stroke="currentColor" stroke-width="1.5"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 9V5.25A2.25 2.25 0 0013.5 3H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21H13.5a2.25 2.25 0 002.25-2.25V15M18 12h-9m0 0l3.75-3.75M9 12l3.75 3.75" />
                            </svg>
                            <span>Logout</span>
                        </button>
                    </li>
                    <style>
                        @keyframes logoutSwalEnter {
                            from {
                                opacity: 0;
                                transform: scale(0.94) translateY(6px);
                            }
                            to {
                                opacity: 1;
                                transform: scale(1) translateY(0);
                            }
                        }
                        @keyframes logoutSwalLeave {
                            from {
                                opacity: 1;
                                transform: scale(1);
                            }
                            to {
                                opacity: 0;
                                transform: scale(0.97);
                            }
                        }
                        @keyframes logoutIconPop {
                            0% {
                                opacity: 0;
                                transform: scale(0.75);
                            }
                            70% {
                                opacity: 1;
                                transform: scale(1.06);
                            }
                            100% {
                                opacity: 1;
                                transform: scale(1);
                            }
                        }
                        .logout-success-swal-popup {
                            border-radius: 20px !important;
                            padding: 28px 24px 24px 24px !important;
                            background: #ffffff !important;
                            box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.24) !important;
                            border: 1px solid #f1f5f9 !important;
                            overflow: hidden !important;
                        }
                        .logout-success-swal-show {
                            animation: logoutSwalEnter 0.24s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
                        }
                        .logout-success-swal-hide {
                            animation: logoutSwalLeave 0.18s ease-in forwards !important;
                        }
                        .logout-success-icon-wrap {
                            width: 68px;
                            height: 68px;
                            margin: 0 auto 16px auto;
                            border-radius: 9999px;
                            background-color: #ECFDF5;
                            box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.1);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            animation: logoutIconPop 0.38s cubic-bezier(0.16, 1, 0.3, 1) forwards;
                        }
                        .logout-success-title {
                            font-size: 20px;
                            font-weight: 700;
                            color: #0f172a;
                            margin: 0 0 8px 0;
                            line-height: 1.3;
                            letter-spacing: -0.01em;
                        }
                        .logout-success-message {
                            font-size: 14px;
                            color: #64748b;
                            margin: 0;
                            line-height: 1.55;
                        }
                        .logout-success-swal-progress {
                            height: 4px !important;
                            background: linear-gradient(90deg, #006A71 0%, #48A6A7 100%) !important;
                        }
                        @media (prefers-reduced-motion: reduce) {
                            .logout-success-swal-show,
                            .logout-success-swal-hide,
                            .logout-success-icon-wrap {
                                animation: none !important;
                            }
                        }
                    </style>
                    <script>
                        window.logout = function () {
                            if (window._logoutInProgress) {
                                return;
                            }
                            window._logoutInProgress = true;
                            window._isLoggingOut = true;

                            $.ajax({
                                url: "{{ route('logout') }}",
                                type: "POST",
                                data: {
                                    _token: "{{ csrf_token() }}",
                                },
                                success: function () {
                                    let hasRedirected = false;
                                    const landingPageUrl = "{{ route('landing.page') }}";

                                    Swal.fire({
                                        html: `
                                            <div style="text-align: center; padding: 4px 4px 6px 4px;">
                                                <div class="logout-success-icon-wrap" aria-hidden="true">
                                                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#10B981" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M15.75 9V5.25A2.25 2.25 0 0013.5 3H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21H13.5a2.25 2.25 0 002.25-2.25V15" />
                                                        <path d="M12 12h9m0 0l-3-3m3 3l-3 3" />
                                                    </svg>
                                                </div>
                                                <h2 class="logout-success-title">Logout Berhasil!</h2>
                                                <p class="logout-success-message">Anda telah berhasil keluar dari sistem. Sampai jumpa kembali!</p>
                                            </div>
                                        `,
                                        width: "min(92vw, 400px)",
                                        backdrop: "rgba(15, 23, 42, 0.48)",
                                        showConfirmButton: false,
                                        showCancelButton: false,
                                        allowOutsideClick: false,
                                        allowEscapeKey: false,
                                        timer: 1000,
                                        timerProgressBar: true,
                                        customClass: {
                                            popup: "logout-success-swal-popup",
                                            timerProgressBar: "logout-success-swal-progress",
                                        },
                                        showClass: {
                                            popup: "logout-success-swal-show",
                                        },
                                        hideClass: {
                                            popup: "logout-success-swal-hide",
                                        },
                                    }).then(() => {
                                        if (!hasRedirected) {
                                            hasRedirected = true;
                                            window.location.replace(landingPageUrl);
                                        }
                                    });
                                },
                                error: function () {
                                    window._logoutInProgress = false;
                                    window._isLoggingOut = false;
                                    Swal.fire({
                                        icon: "error",
                                        title: "Logout Gagal",
                                        text: "Terjadi kesalahan saat keluar dari sistem. Silakan coba lagi.",
                                        confirmButtonText: "Tutup",
                                        confirmButtonColor: "#48A6A7",
                                    });
                                }
                            });
                        };
                    </script>
                </ul>
            </div>
        </div>
    </div>
</div>
@include('components.customer-service-floating')