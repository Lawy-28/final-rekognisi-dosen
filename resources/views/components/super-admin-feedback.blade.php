@if (Auth::check() && Auth::user()->isInSuperAdminMode())
@php
    $saSuccessMessage = session('success');
    $saErrorMessage = session('error');
    $saValidationErrors = isset($errors) && $errors->any() ? $errors->all() : [];

    $saInitialResult = null;
    if (!empty($saValidationErrors)) {
        $saInitialResult = [
            'type' => 'validation',
            'title' => 'Periksa Kembali Input Anda',
            'message' => 'Terdapat beberapa kesalahan validasi yang perlu diperbaiki sebelum data dapat disimpan:',
            'errors' => $saValidationErrors,
            'autoClose' => false,
        ];
    } elseif (!empty($saErrorMessage)) {
        $saInitialResult = [
            'type' => 'error',
            'title' => 'Gagal Memproses Permintaan',
            'message' => (string) $saErrorMessage,
            'errors' => [],
            'autoClose' => false,
        ];
    } elseif (!empty($saSuccessMessage)) {
        $saInitialResult = [
            'type' => 'success',
            'title' => 'Perubahan Berhasil Disimpan',
            'message' => (string) $saSuccessMessage,
            'errors' => [],
            'autoClose' => true,
        ];
    }
@endphp

{{-- Inline Validation Summary tetap tersedia di halaman agar pengguna dapat memperbaiki input sambil melihat daftar error --}}
@if (!empty($saValidationErrors))
    <div class="sa-inline-validation" role="alert" aria-live="polite">
        <p class="sa-inline-validation-title">
            <svg style="width: 16px; height: 16px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <span>Terdapat kesalahan pada input konfigurasi:</span>
        </p>
        <ul>
            @foreach ($saValidationErrors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- 1. Centered Result Feedback Dialog (Success / Error / Validation) --}}
<div id="saResultBackdrop" class="sa-fb-backdrop" role="dialog" aria-modal="true" aria-labelledby="saResultTitle" aria-hidden="true">
    <div class="sa-fb-dialog" onclick="event.stopPropagation()">
        <button type="button" id="saResultCloseX" class="sa-fb-close-x" aria-label="Tutup notifikasi">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="sa-fb-body">
            <div id="saResultIcon" class="sa-fb-icon is-success" aria-hidden="true"></div>
            <div class="sa-fb-content">
                <h3 id="saResultTitle" class="sa-fb-title">{{ $saInitialResult['title'] ?? '' }}</h3>
                <p id="saResultMessage" class="sa-fb-message">{{ $saInitialResult['message'] ?? '' }}</p>
                <ul id="saResultErrorList" class="sa-fb-list" style="display: none;"></ul>
            </div>
        </div>

        <div id="saResultFooter" class="sa-fb-footer" style="display: none;">
            <button type="button" id="saResultOkBtn" class="sa-fb-btn sa-fb-btn-indigo">Mengerti</button>
        </div>

        <div id="saResultProgress" class="sa-fb-progress" style="display: none;">
            <div id="saResultProgressBar" class="sa-fb-progress-bar"></div>
        </div>
    </div>
</div>

{{-- 2. Centered Confirmation Modal (Tindakan Penting: Simpan Konfigurasi, Reset, Hapus, Arsipkan) --}}
<div id="saConfirmBackdrop" class="sa-fb-backdrop" role="dialog" aria-modal="true" aria-labelledby="saConfirmTitle" aria-hidden="true">
    <div class="sa-fb-dialog" onclick="event.stopPropagation()">
        <button type="button" id="saConfirmCloseX" class="sa-fb-close-x" aria-label="Batal dan tutup dialog">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="sa-fb-body">
            <div id="saConfirmIcon" class="sa-fb-icon is-confirm-warning" aria-hidden="true"></div>
            <div class="sa-fb-content">
                <h3 id="saConfirmTitle" class="sa-fb-title">Konfirmasi Tindakan</h3>
                <p id="saConfirmMessage" class="sa-fb-message"></p>
            </div>
        </div>

        <div class="sa-fb-footer">
            <button type="button" id="saConfirmCancelBtn" class="sa-fb-btn sa-fb-btn-cancel">Batal</button>
            <button type="button" id="saConfirmProceedBtn" class="sa-fb-btn sa-fb-btn-indigo">Lanjutkan</button>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__saFeedbackInitialized) {
            return;
        }
        window.__saFeedbackInitialized = true;

        const ICONS = {
            success: '<svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>',
            error: '<svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>',
            validation: '<svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>',
            warning: '<svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>',
            danger: '<svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>',
            indigo: '<svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        };

        const resultBackdrop = document.getElementById('saResultBackdrop');
        const resultIcon = document.getElementById('saResultIcon');
        const resultTitle = document.getElementById('saResultTitle');
        const resultMessage = document.getElementById('saResultMessage');
        const resultErrorList = document.getElementById('saResultErrorList');
        const resultFooter = document.getElementById('saResultFooter');
        const resultOkBtn = document.getElementById('saResultOkBtn');
        const resultCloseX = document.getElementById('saResultCloseX');
        const resultProgress = document.getElementById('saResultProgress');
        const resultProgressBar = document.getElementById('saResultProgressBar');

        const confirmBackdrop = document.getElementById('saConfirmBackdrop');
        const confirmIcon = document.getElementById('saConfirmIcon');
        const confirmTitle = document.getElementById('saConfirmTitle');
        const confirmMessage = document.getElementById('saConfirmMessage');
        const confirmCancelBtn = document.getElementById('saConfirmCancelBtn');
        const confirmProceedBtn = document.getElementById('saConfirmProceedBtn');
        const confirmCloseX = document.getElementById('saConfirmCloseX');

        let autoCloseTimer = null;
        let pendingForm = null;
        let pendingSubmitter = null;
        let isConfirmSubmitting = false;

        function closeResultDialog() {
            if (autoCloseTimer) {
                clearTimeout(autoCloseTimer);
                autoCloseTimer = null;
            }
            if (!resultBackdrop) return;
            resultBackdrop.classList.remove('is-open');
            resultBackdrop.setAttribute('aria-hidden', 'true');
        }

        function showResultDialog(payload) {
            if (!resultBackdrop || !payload) return;

            if (autoCloseTimer) {
                clearTimeout(autoCloseTimer);
                autoCloseTimer = null;
            }

            const type = payload.type || 'success';
            resultIcon.className = 'sa-fb-icon is-' + type;
            resultIcon.innerHTML = ICONS[type] || ICONS.success;
            resultTitle.textContent = payload.title || '';
            resultMessage.textContent = payload.message || '';

            const errs = Array.isArray(payload.errors) ? payload.errors : [];
            if (errs.length > 0) {
                resultErrorList.innerHTML = '';
                errs.forEach(function (errText) {
                    const li = document.createElement('li');
                    li.textContent = String(errText);
                    resultErrorList.appendChild(li);
                });
                resultErrorList.style.display = 'block';
            } else {
                resultErrorList.style.display = 'none';
                resultErrorList.innerHTML = '';
            }

            if (payload.autoClose) {
                resultFooter.style.display = 'none';
                resultProgress.style.display = 'block';
                // Reset CSS countdown animation
                resultProgressBar.style.animation = 'none';
                void resultProgressBar.offsetWidth;
                resultProgressBar.style.animation = 'saFbCountdown 3.2s linear forwards';

                autoCloseTimer = setTimeout(closeResultDialog, 3200);
            } else {
                resultProgress.style.display = 'none';
                resultFooter.style.display = 'flex';
                resultOkBtn.textContent = type === 'validation' ? 'Perbaiki Input' : 'Tutup';
            }

            resultBackdrop.classList.add('is-open');
            resultBackdrop.setAttribute('aria-hidden', 'false');
        }

        function closeConfirmModal() {
            if (isConfirmSubmitting) return;
            pendingForm = null;
            pendingSubmitter = null;
            if (!confirmBackdrop) return;
            confirmBackdrop.classList.remove('is-open');
            confirmBackdrop.setAttribute('aria-hidden', 'true');
        }

        function openConfirmModal(form, submitter) {
            if (!confirmBackdrop || !form) return;

            pendingForm = form;
            pendingSubmitter = submitter || null;
            isConfirmSubmitting = false;

            const title = form.getAttribute('data-sa-confirm-title') || 'Konfirmasi Tindakan';
            const message = form.getAttribute('data-sa-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            const variant = form.getAttribute('data-sa-confirm-variant') || 'warning'; // warning | danger | indigo
            const proceedLabel = form.getAttribute('data-sa-confirm-ok') || 'Lanjutkan';

            confirmTitle.textContent = title;
            confirmMessage.textContent = message;
            confirmProceedBtn.textContent = proceedLabel;
            confirmProceedBtn.disabled = false;
            confirmCancelBtn.disabled = false;

            if (variant === 'danger') {
                confirmIcon.className = 'sa-fb-icon is-confirm-danger';
                confirmIcon.innerHTML = ICONS.danger;
                confirmProceedBtn.className = 'sa-fb-btn sa-fb-btn-danger';
            } else if (variant === 'indigo') {
                confirmIcon.className = 'sa-fb-icon is-confirm-indigo';
                confirmIcon.innerHTML = ICONS.indigo;
                confirmProceedBtn.className = 'sa-fb-btn sa-fb-btn-indigo';
            } else {
                confirmIcon.className = 'sa-fb-icon is-confirm-warning';
                confirmIcon.innerHTML = ICONS.warning;
                confirmProceedBtn.className = 'sa-fb-btn sa-fb-btn-amber';
            }

            confirmBackdrop.classList.add('is-open');
            confirmBackdrop.setAttribute('aria-hidden', 'false');
            confirmProceedBtn.focus();
        }

        if (resultCloseX) resultCloseX.addEventListener('click', closeResultDialog);
        if (resultOkBtn) resultOkBtn.addEventListener('click', closeResultDialog);
        if (resultBackdrop) resultBackdrop.addEventListener('click', closeResultDialog);

        if (confirmCloseX) confirmCloseX.addEventListener('click', closeConfirmModal);
        if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', closeConfirmModal);
        if (confirmBackdrop) confirmBackdrop.addEventListener('click', closeConfirmModal);

        if (confirmProceedBtn) {
            confirmProceedBtn.addEventListener('click', function () {
                if (!pendingForm || isConfirmSubmitting) {
                    return;
                }

                const targetForm = pendingForm;
                const targetSubmitter = pendingSubmitter;
                if (targetForm.dataset.saSubmitting === '1') {
                    return;
                }

                isConfirmSubmitting = true;
                targetForm.dataset.saConfirmed = '1';
                confirmProceedBtn.disabled = true;
                confirmCancelBtn.disabled = true;
                confirmProceedBtn.textContent = 'Memproses...';

                // Gunakan requestSubmit() agar validasi HTML5, listener submit (Alpine/JS),
                // dan name/value tombol submitter tetap berjalan secara utuh.
                if (typeof targetForm.requestSubmit === 'function') {
                    const validSubmitter = targetSubmitter
                        && targetForm.contains(targetSubmitter)
                        && !targetSubmitter.disabled
                        ? targetSubmitter
                        : null;

                    if (validSubmitter) {
                        targetForm.requestSubmit(validSubmitter);
                    } else {
                        targetForm.requestSubmit();
                    }

                    // Jika validasi HTML5 atau listener lain membatalkan submit, pulihkan state modal
                    if (targetForm.dataset.saSubmitting !== '1') {
                        delete targetForm.dataset.saConfirmed;
                        isConfirmSubmitting = false;
                        confirmProceedBtn.disabled = false;
                        confirmCancelBtn.disabled = false;
                        closeConfirmModal();
                    }
                } else {
                    // Fallback hanya untuk browser lama tanpa dukungan requestSubmit()
                    targetForm.dataset.saSubmitting = '1';
                    HTMLFormElement.prototype.submit.call(targetForm);
                }
            });
        }

        // Capture phase: cegat submit sebelum listener lain berjalan saat konfirmasi belum diberikan
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            if (!form.hasAttribute('data-sa-confirm')) {
                return;
            }
            if (form.dataset.saSubmitting === '1') {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }
            if (form.dataset.saConfirmed === '1') {
                delete form.dataset.saConfirmed;
                form.dataset.saSubmitting = '1';
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();
            openConfirmModal(form, event.submitter || null);
        }, true);

        // Bubble phase: jika listener lain membatalkan submit setelah dikonfirmasi, buka kembali guard
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-sa-confirm')) {
                return;
            }
            if (event.defaultPrevented && form.dataset.saSubmitting === '1') {
                delete form.dataset.saSubmitting;
            }
        }, false);

        // Dukungan tombol Escape untuk menutup dialog secara aman
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            if (confirmBackdrop && confirmBackdrop.classList.contains('is-open')) {
                closeConfirmModal();
                return;
            }
            if (resultBackdrop && resultBackdrop.classList.contains('is-open')) {
                closeResultDialog();
            }
        });

        // Ekspos helper opsional khusus Super Admin
        window.SaFeedback = {
            showResult: showResultDialog,
            closeResult: closeResultDialog,
        };

        const initialResult = @json($saInitialResult);
        if (initialResult) {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    requestAnimationFrame(function () {
                        showResultDialog(initialResult);
                    });
                });
            } else {
                requestAnimationFrame(function () {
                    showResultDialog(initialResult);
                });
            }
        }
    })();
</script>
@endif
