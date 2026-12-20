@if (Auth::check() && session()->pull('welcome_login_toast'))
    @php
        $welcomeUser = Auth::user();
        $welcomeProfil = $welcomeUser->getTableDatabase();
        $welcomeFoto = $welcomeProfil?->foto_profile;
        $welcomeHasFoto = !empty($welcomeFoto) && file_exists(public_path($welcomeFoto));
        $rawWelcomeName = trim((string) $welcomeUser->displayName());

        if ($welcomeUser->isInSuperAdminMode()) {
            $welcomeName = 'Super Admin';
            $welcomeRoleLabel = 'Super Admin';
        } elseif ($welcomeUser->role === 'admin' && preg_match('/^admin\s+yarsi$/i', $rawWelcomeName)) {
            $welcomeName = 'Admin FTI';
            $welcomeRoleLabel = 'Admin FTI';
        } else {
            $welcomeName = $rawWelcomeName !== '' ? $rawWelcomeName : 'Pengguna';
            $welcomeRoleLabel = match ($welcomeUser->role) {
                'admin' => 'Admin FTI',
                'penanggung_jawab' => 'Penanggung Jawab',
                'tendik' => 'Tendik',
                default => 'Dosen',
            };
        }

        $welcomeInitials = \App\Models\User::initialsFromName($welcomeName);
    @endphp

    <style>
        @keyframes welcomeToastEnter {
            from {
                opacity: 0;
                transform: translateY(-18px) scale(0.97);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes welcomeToastLeave {
            from {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            to {
                opacity: 0;
                transform: translateY(-14px) scale(0.98);
            }
        }

        .welcome-toast-wrapper {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 70;
            width: fit-content;
            max-width: min(560px, calc(100vw - 32px));
            pointer-events: none;
            display: flex;
            justify-content: center;
        }

        .welcome-toast-card {
            pointer-events: auto;
            width: fit-content;
            max-width: 100%;
            background: #FFFFFF;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 16px;
            box-shadow: 0 14px 34px -8px rgba(15, 23, 42, 0.14), 0 4px 12px -2px rgba(15, 23, 42, 0.06);
            padding: 13px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            animation: welcomeToastEnter 0.36s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .welcome-toast-card.is-leaving {
            animation: welcomeToastLeave 0.32s ease-in forwards;
        }

        .welcome-toast-avatar-img {
            width: 44px;
            height: 44px;
            min-width: 44px;
            min-height: 44px;
            border-radius: 9999px;
            object-fit: cover;
            border: 1.5px solid #E2E8F0;
            flex-shrink: 0;
        }

        .welcome-toast-avatar-initials {
            width: 44px;
            height: 44px;
            min-width: 44px;
            min-height: 44px;
            border-radius: 9999px;
            background-color: #F1F5F9;
            border: 1.5px solid #E2E8F0;
            color: #334155;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.03em;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            user-select: none;
        }

        .welcome-toast-body {
            min-width: 0;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .welcome-toast-title {
            margin: 0;
            font-size: 14.5px;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.35;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .welcome-toast-role {
            margin: 0;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .welcome-toast-subtitle {
            margin: 1px 0 0;
            font-size: 12px;
            color: #64748B;
            line-height: 1.4;
        }

        @media (max-width: 480px) {
            .welcome-toast-wrapper {
                top: 14px;
            }
            .welcome-toast-card {
                padding: 11px 14px;
                gap: 11px;
                border-radius: 14px;
            }
            .welcome-toast-avatar-img,
            .welcome-toast-avatar-initials {
                width: 38px;
                height: 38px;
                min-width: 38px;
                min-height: 38px;
                font-size: 13px;
            }
            .welcome-toast-title {
                font-size: 13.5px;
            }
            .welcome-toast-role {
                font-size: 12px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .welcome-toast-card,
            .welcome-toast-card.is-leaving {
                animation: none !important;
            }
        }
    </style>

    <div id="welcomeLoginToast" class="welcome-toast-wrapper" role="status" aria-live="polite" aria-atomic="true">
        <div id="welcomeLoginToastCard" class="welcome-toast-card">
            @if ($welcomeHasFoto)
                <img id="welcomeToastAvatarImg"
                    src="{{ asset($welcomeFoto) }}"
                    alt="{{ $welcomeName }}"
                    class="welcome-toast-avatar-img"
                    onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.style.display='flex'; }" />
                <div id="welcomeToastAvatarInitials" class="welcome-toast-avatar-initials" style="display: none;">
                    {{ $welcomeInitials }}
                </div>
            @else
                <div id="welcomeToastAvatarInitials" class="welcome-toast-avatar-initials" style="display: flex;">
                    {{ $welcomeInitials }}
                </div>
            @endif

            <div class="welcome-toast-body">
                <p id="welcomeToastTitle" class="welcome-toast-title">Selamat Datang, {{ $welcomeName }}! 👋</p>
                <p id="welcomeToastRole" class="welcome-toast-role">{{ $welcomeRoleLabel }}</p>
                <p id="welcomeToastSubtitle" class="welcome-toast-subtitle">Senang melihat Anda kembali.</p>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var wrapper = document.getElementById('welcomeLoginToast');
            var card = document.getElementById('welcomeLoginToastCard');
            if (!wrapper || !card) return;

            var dismissed = false;
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function dismissWelcomeToast() {
                if (dismissed) return;
                dismissed = true;
                if (reducedMotion) {
                    wrapper.remove();
                    return;
                }
                card.classList.add('is-leaving');
                window.setTimeout(function () {
                    wrapper.remove();
                }, 320);
            }

            window.setTimeout(dismissWelcomeToast, 3000);
        })();
    </script>
@endif
