@if (Auth::check() && Auth::user()->isInSuperAdminMode())
<style id="super-admin-design-system">
    :root {
        --sa-pine: #164E4A;
        --sa-pine-dark: #113D3A;
        --sa-forest-teal: #26736B;
        --sa-mist-green: #D8EAE5;
        --sa-mist-soft: #EDF5F3;
        --sa-mist-border: #B8D8CF;
        --sa-bronze: #D6A354;
        --sa-ivory: #F5F5F0;
        --sa-amber-600: #D97706;
        --sa-amber-700: #B45309;
        --sa-amber-50: #FFFBEB;
        --sa-amber-200: #FDE68A;
        --sa-emerald-600: #059669;
        --sa-emerald-50: #ECFDF5;
        --sa-emerald-200: #A7F3D0;
        --sa-rose-600: #DC2626;
        --sa-rose-700: #B91C1C;
        --sa-rose-50: #FEF2F2;
        --sa-rose-200: #FECACA;
        --sa-surface: #FFFFFF;
        --sa-canvas: #F5F5F0;
        --sa-border: #E2E8F0;
        --sa-text-primary: #334155;
        --sa-text-secondary: #475569;
        --sa-text-muted: #64748B;
    }

    body,
    body > main {
        background-color: var(--sa-ivory) !important;
    }

    /* Feedback Backdrop & Centered Dialog */
    .sa-fb-backdrop {
        position: fixed;
        inset: 0;
        z-index: 120;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background-color: rgba(15, 23, 42, 0.48);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.16s ease, visibility 0.16s ease;
    }

    .sa-fb-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .sa-fb-dialog {
        position: relative;
        width: 100%;
        max-width: 430px;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 20px 40px -12px rgba(15, 23, 42, 0.24), 0 4px 12px -2px rgba(15, 23, 42, 0.08);
        overflow: hidden;
        transform: translateY(8px) scale(0.97);
        opacity: 0;
        transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.16s ease;
    }

    .sa-fb-backdrop.is-open .sa-fb-dialog {
        transform: translateY(0) scale(1);
        opacity: 1;
    }

    .sa-fb-body {
        padding: 22px 22px 18px 22px;
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }

    .sa-fb-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-fb-icon.is-success {
        background-color: var(--sa-emerald-50);
        color: var(--sa-emerald-600);
        border: 1px solid var(--sa-emerald-200);
    }

    .sa-fb-icon.is-error,
    .sa-fb-icon.is-validation {
        background-color: var(--sa-rose-50);
        color: var(--sa-rose-600);
        border: 1px solid var(--sa-rose-200);
    }

    .sa-fb-icon.is-confirm-warning {
        background-color: var(--sa-amber-50);
        color: var(--sa-amber-600);
        border: 1px solid var(--sa-amber-200);
    }

    .sa-fb-icon.is-confirm-danger {
        background-color: var(--sa-rose-50);
        color: var(--sa-rose-600);
        border: 1px solid var(--sa-rose-200);
    }

    .sa-fb-icon.is-confirm-indigo {
        background-color: var(--sa-mist-green);
        color: var(--sa-pine);
        border: 1px solid var(--sa-mist-border);
    }

    .sa-fb-content {
        flex: 1;
        min-width: 0;
    }

    .sa-fb-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: var(--sa-text-primary);
        line-height: 1.35;
        padding-right: 22px;
    }

    .sa-fb-message {
        margin: 5px 0 0 0;
        font-size: 13px;
        color: var(--sa-text-secondary);
        line-height: 1.5;
        word-wrap: break-word;
    }

    .sa-fb-list {
        margin: 8px 0 0 0;
        padding-left: 18px;
        font-size: 12.5px;
        color: #991b1b;
        line-height: 1.5;
        max-height: 160px;
        overflow-y: auto;
    }

    .sa-fb-close-x {
        position: absolute;
        top: 14px;
        right: 14px;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #94a3b8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .sa-fb-close-x:hover {
        background-color: #f1f5f9;
        color: #334155;
    }

    .sa-fb-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        padding: 12px 22px;
        background-color: #f8fafc;
        border-top: 1px solid #f1f5f9;
    }

    .sa-fb-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 15px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }

    .sa-fb-btn:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }

    .sa-fb-btn-cancel {
        background-color: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
    }

    .sa-fb-btn-cancel:hover:not(:disabled) {
        background-color: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .sa-fb-btn-indigo {
        background-color: var(--sa-forest-teal);
        color: #ffffff;
        border: 1px solid var(--sa-forest-teal);
    }

    .sa-fb-btn-indigo:hover:not(:disabled) {
        background-color: var(--sa-pine);
        border-color: var(--sa-pine);
    }

    .sa-fb-btn-amber {
        background-color: var(--sa-amber-600);
        color: #ffffff;
        border: 1px solid var(--sa-amber-600);
    }

    .sa-fb-btn-amber:hover:not(:disabled) {
        background-color: var(--sa-amber-700);
    }

    .sa-fb-btn-danger {
        background-color: var(--sa-rose-600);
        color: #ffffff;
        border: 1px solid var(--sa-rose-600);
    }

    .sa-fb-btn-danger:hover:not(:disabled) {
        background-color: var(--sa-rose-700);
    }

    .sa-fb-progress {
        height: 3px;
        width: 100%;
        background-color: #e2e8f0;
        overflow: hidden;
    }

    .sa-fb-progress-bar {
        height: 100%;
        width: 100%;
        background-color: var(--sa-emerald-600);
        transform-origin: left center;
        animation: saFbCountdown 3.2s linear forwards;
    }

    @keyframes saFbCountdown {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }

    /* Inline Validation Summary Banner (persists on page so user can fix fields easily) */
    .sa-inline-validation {
        margin-top: 16px;
        padding: 14px 18px;
        border-radius: 12px;
        background-color: var(--sa-rose-50);
        border: 1px solid var(--sa-rose-200);
        color: #991b1b;
        font-size: 13px;
    }

    .sa-inline-validation-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 6px 0;
        font-weight: 700;
        color: #991b1b;
    }

    .sa-inline-validation ul {
        margin: 0;
        padding-left: 20px;
        line-height: 1.5;
    }
</style>
@endif
