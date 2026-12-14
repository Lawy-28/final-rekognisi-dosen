@php
    $renderSection = $section ?? 'all';
    $workflowSubmitUrl = route('dynamic-rekognisi.submit', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
    ]);
    $workflowApproveUrl = route('dynamic-rekognisi.approve', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
    ]);
    $workflowRejectUrl = route('dynamic-rekognisi.reject', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
    ]);

    $firstSubmittedAt = $workflowTimestamps['first_submitted_at'] ?? null;
    $resubmittedAt = $workflowTimestamps['resubmitted_at'] ?? null;
    $approvedAt = $workflowTimestamps['approved_at'] ?? null;
    $approvedBy = $workflowTimestamps['approved_by'] ?? null;
    $lastRejectedAt = $workflowTimestamps['last_rejected_at'] ?? null;
@endphp

@if (in_array($renderSection, ['all', 'actions'], true))
<!-- Aksi Workflow Horizontal di Bawah Card Kiri (persis pola detail-rekognisi.blade.php:641-663) -->
@php
    $canApproveAction = $canVerify && $submission->status !== \App\Models\DynamicRekognisiSubmission::STATUS_DISETUJUI;
    $canRejectAction = $canVerify && $submission->status !== \App\Models\DynamicRekognisiSubmission::STATUS_DITOLAK;
@endphp
@if (!empty($canEdit) || $canSubmit || $canApproveAction || $canRejectAction)
    <div class="mt-6 space-y-4"
        id="dynamicWorkflowActionsCard"
        x-data="{ openRejectForm: false, rejectReason: '' }">
        <div class="flex flex-wrap items-center justify-start gap-4">
            @if (!empty($canEdit))
                <button type="button" id="btnUbahDynamicShortcut"
                    x-show="!editMode"
                    disabled
                    title="Klik Edit {{ $definition->name }} di kanan atas untuk mengaktifkan perubahan data"
                    class="cursor-not-allowed opacity-50 bg-[#5F9AB8] border-2 border-[#457B9D] text-white font-medium py-2 px-4 rounded-lg transition duration-300">
                    Ubah {{ $definition->name }}
                </button>
            @endif

            @if ($canSubmit && !$isResubmit)
                <button type="button" id="btnDynamicWorkflowSubmit"
                    onclick="triggerDynamicWorkflowSubmit(false)"
                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                    <span id="btnDynamicWorkflowSubmitLabel">Ajukan {{ $definition->name }}</span>
                </button>
            @endif

            @if ($canSubmit && $isResubmit)
                <button type="button" id="btnDynamicWorkflowResubmit"
                    onclick="triggerDynamicWorkflowSubmit(true)"
                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                    <span id="btnDynamicWorkflowResubmitLabel">Ajukan {{ $definition->name }}</span>
                </button>
            @endif

            @if ($canApproveAction)
                <button type="button" id="btnDynamicWorkflowApprove"
                    onclick="triggerDynamicWorkflowApprove()"
                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                    <span id="btnDynamicWorkflowApproveLabel">Setujui {{ $definition->name }}</span>
                </button>
            @endif

            @if ($canRejectAction)
                <button type="button" id="btnDynamicWorkflowRejectToggle"
                    @click="openRejectForm = !openRejectForm"
                    class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                    <span>Tolak {{ $definition->name }}</span>
                </button>
            @endif
        </div>

        @if ($canRejectAction)
            <div x-show="openRejectForm" style="display: none; border: 1px solid #fecaca; background-color: #fef2f2;"
                class="rounded-xl p-4">
                <form id="dynamicWorkflowRejectForm" method="POST" action="{{ $workflowRejectUrl }}" class="space-y-3" novalidate>
                    @csrf
                    <div>
                        <label for="dynamicRejectReasonInput" class="block text-xs font-semibold text-red-900 mb-1">
                            Alasan Penolakan <span class="text-red-600">*</span>
                        </label>
                        <textarea id="dynamicRejectReasonInput" name="alasan_penolakan" rows="3" maxlength="2000"
                            x-model="rejectReason"
                            placeholder="Tuliskan alasan penolakan pengajuan ini..."
                            class="w-full rounded-lg border border-red-300 bg-white p-2.5 text-sm text-gray-800 focus:border-red-500 focus:ring-red-500"></textarea>
                        <div class="flex items-center justify-between mt-1">
                            <p id="dynamicRejectReasonError" class="text-xs text-red-600 hidden" role="alert"></p>
                            <p class="text-[11px] text-gray-500 ml-auto">
                                <span x-text="Array.from(rejectReason).length">0</span> / 2000
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="openRejectForm = false"
                            class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" id="btnDynamicWorkflowRejectConfirm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 disabled:opacity-60 disabled:cursor-not-allowed transition cursor-pointer">
                            <span id="btnDynamicWorkflowRejectConfirmLabel">Konfirmasi Tolak</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endif
@endif

@if (in_array($renderSection, ['all', 'history'], true))
<!-- Riwayat Workflow & Alasan Penolakan (Read-Only, Tanpa Tombol Hapus) -->
<div class="space-y-3" id="dynamicWorkflowHistoryCard">
    <div class="flex items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-gray-800">Riwayat Workflow</h3>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
            {{ count($workflowLogs) }}
        </span>
    </div>

    @if ($firstSubmittedAt || $resubmittedAt || $approvedAt || $lastRejectedAt)
        <div class="rounded-xl bg-gray-50 border border-gray-200 p-4 space-y-2 text-xs">
            @if ($firstSubmittedAt)
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-500">Diajukan</span>
                    <span class="font-medium text-gray-800">{{ $firstSubmittedAt->format('d M Y, H:i') }}</span>
                </div>
            @endif
            @if ($resubmittedAt)
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-500">Diajukan Ulang</span>
                    <span class="font-medium text-gray-800">{{ $resubmittedAt->format('d M Y, H:i') }}</span>
                </div>
            @endif
            @if ($approvedAt)
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-500">Disetujui</span>
                    <span class="font-semibold text-[#006A71]">{{ $approvedAt->format('d M Y, H:i') }}</span>
                </div>
                @if (!empty($approvedBy['nama_lengkap']))
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">Disetujui Oleh</span>
                        <span class="font-medium text-gray-800">{{ $approvedBy['nama_lengkap'] }}</span>
                    </div>
                @endif
            @endif
            @if ($lastRejectedAt)
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-500">Terakhir Ditolak</span>
                    <span class="font-semibold text-red-700">{{ $lastRejectedAt->format('d M Y, H:i') }}</span>
                </div>
            @endif
        </div>
    @endif

    @if (!empty($rejectionReasons))
        <div class="space-y-2.5" id="dynamicRejectionReasonsList">
            <p class="text-xs font-bold text-red-800 uppercase tracking-wide">Riwayat Alasan Penolakan</p>
            @foreach ($rejectionReasons as $rejection)
                <div class="rounded-xl border border-red-200 border-l-4 border-l-red-500 bg-red-50/60 p-3.5 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs font-semibold text-gray-900">{{ $rejection['nama_lengkap'] }}</span>
                            <x-rejection-badge />
                        </div>
                        <span class="text-[11px] text-gray-500">
                            {{ $rejection['rejected_at']?->format('d M Y, H:i') ?? '-' }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-800 whitespace-pre-line break-words">{{ $rejection['reason'] }}</p>
                </div>
            @endforeach
        </div>
    @endif

    <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1" id="dynamicWorkflowTimeline">
        @forelse ($workflowLogs as $log)
            @php
                $logBadge = match ($log['type']) {
                    \App\Models\DynamicRekognisiComment::TYPE_STATUS_SUBMITTED => ['label' => 'Diajukan', 'class' => 'bg-amber-100 text-amber-800'],
                    \App\Models\DynamicRekognisiComment::TYPE_STATUS_RESUBMITTED => ['label' => 'Diajukan Ulang', 'class' => 'bg-blue-100 text-blue-800'],
                    \App\Models\DynamicRekognisiComment::TYPE_STATUS_APPROVED => ['label' => 'Disetujui', 'class' => 'bg-[#E0F4F5] text-[#006A71]'],
                    \App\Models\DynamicRekognisiComment::TYPE_REJECTION_REASON => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-red-700'],
                    default => ['label' => 'Aktivitas', 'class' => 'bg-gray-100 text-gray-700'],
                };
            @endphp
            <div class="rounded-xl bg-gray-50 border border-gray-200 p-3 space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $logBadge['class'] }}">
                            {{ $logBadge['label'] }}
                        </span>
                        <span class="text-xs font-semibold text-gray-800 truncate">{{ $log['nama_lengkap'] }}</span>
                    </div>
                    <span class="text-[11px] text-gray-500">
                        {{ $log['created_at']?->format('d M Y, H:i') ?? '-' }}
                    </span>
                </div>
                <p class="text-xs text-gray-700 whitespace-pre-line break-words">{{ $log['message'] }}</p>
            </div>
        @empty
            <div class="text-center text-xs text-gray-500 py-3">
                Belum ada riwayat aktivitas workflow.
            </div>
        @endforelse
    </div>
</div>
@endif

@if (in_array($renderSection, ['all', 'actions'], true) && ($canSubmit || $canVerify))
    <script>
        (function () {
            const csrfToken = @json(csrf_token());
            const workflowSubmitUrl = @json($workflowSubmitUrl);
            const workflowApproveUrl = @json($workflowApproveUrl);
            const workflowRejectUrl = @json($workflowRejectUrl);

            let isProcessingWorkflow = false;

            function extractWorkflowError(payload, fallback) {
                if (payload && payload.errors) {
                    const firstKey = Object.keys(payload.errors)[0];
                    if (firstKey && Array.isArray(payload.errors[firstKey]) && payload.errors[firstKey][0]) {
                        return payload.errors[firstKey][0];
                    }
                }
                if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
                    return payload.message;
                }
                return fallback;
            }

            function workflowAlert(icon, title, text) {
                if (typeof Swal !== 'undefined') {
                    return Swal.fire({ icon, title, text });
                }
                window.alert(title + ': ' + text);
                return Promise.resolve();
            }

            function workflowConfirm(title, text, confirmButtonText, confirmButtonColor) {
                if (typeof Swal !== 'undefined') {
                    return Swal.fire({
                        icon: 'question',
                        title,
                        text,
                        showCancelButton: true,
                        confirmButtonColor,
                        cancelButtonColor: '#6B7280',
                        confirmButtonText,
                        cancelButtonText: 'Batal',
                    }).then((res) => Boolean(res.isConfirmed));
                }
                return Promise.resolve(window.confirm(text));
            }

            window.triggerDynamicWorkflowSubmit = async function (isResubmit) {
                if (isProcessingWorkflow) {
                    return;
                }

                const confirmed = await workflowConfirm(
                    isResubmit ? 'Konfirmasi Ajukan Ulang' : 'Konfirmasi Pengajuan',
                    isResubmit
                        ? 'Apakah Anda yakin ingin mengajukan ulang pengajuan ini untuk diverifikasi?'
                        : 'Apakah Anda yakin ingin mengajukan pengajuan ini untuk diverifikasi?',
                    isResubmit ? 'Ya, Ajukan Ulang' : 'Ya, Ajukan',
                    '#006A71'
                );

                if (!confirmed) {
                    return;
                }

                const btn = document.getElementById(isResubmit ? 'btnDynamicWorkflowResubmit' : 'btnDynamicWorkflowSubmit');
                const label = document.getElementById(isResubmit ? 'btnDynamicWorkflowResubmitLabel' : 'btnDynamicWorkflowSubmitLabel');
                const originalText = label ? label.textContent : '';

                isProcessingWorkflow = true;
                if (btn) btn.disabled = true;
                if (label) label.textContent = 'Memproses...';

                try {
                    const response = await fetch(workflowSubmitUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({}),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        await workflowAlert('error', 'Gagal', extractWorkflowError(payload, 'Gagal mengajukan pengajuan.'));
                        return;
                    }

                    await workflowAlert('success', 'Berhasil', payload.message || 'Pengajuan berhasil diajukan.');
                    window.location.reload();
                } catch (err) {
                    await workflowAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat memproses pengajuan.');
                } finally {
                    isProcessingWorkflow = false;
                    if (btn) btn.disabled = false;
                    if (label) label.textContent = originalText;
                }
            };

            window.triggerDynamicWorkflowApprove = async function () {
                if (isProcessingWorkflow) {
                    return;
                }

                const confirmed = await workflowConfirm(
                    'Konfirmasi Persetujuan',
                    'Apakah Anda yakin ingin menyetujui pengajuan ini?',
                    'Ya, Setujui',
                    '#006A71'
                );

                if (!confirmed) {
                    return;
                }

                const btn = document.getElementById('btnDynamicWorkflowApprove');
                const label = document.getElementById('btnDynamicWorkflowApproveLabel');
                const originalText = label ? label.textContent : 'Setujui Pengajuan';

                isProcessingWorkflow = true;
                if (btn) btn.disabled = true;
                if (label) label.textContent = 'Menyetujui...';

                try {
                    const response = await fetch(workflowApproveUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({}),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        await workflowAlert('error', 'Gagal', extractWorkflowError(payload, 'Gagal menyetujui pengajuan.'));
                        return;
                    }

                    await workflowAlert('success', 'Berhasil', payload.message || 'Pengajuan berhasil disetujui.');
                    window.location.reload();
                } catch (err) {
                    await workflowAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat menyetujui pengajuan.');
                } finally {
                    isProcessingWorkflow = false;
                    if (btn) btn.disabled = false;
                    if (label) label.textContent = originalText;
                }
            };

            const rejectForm = document.getElementById('dynamicWorkflowRejectForm');
            if (rejectForm) {
                rejectForm.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (isProcessingWorkflow) {
                        return;
                    }

                    const input = document.getElementById('dynamicRejectReasonInput');
                    const errorEl = document.getElementById('dynamicRejectReasonError');
                    const btn = document.getElementById('btnDynamicWorkflowRejectConfirm');
                    const label = document.getElementById('btnDynamicWorkflowRejectConfirmLabel');
                    const trimmed = (input?.value || '').trim();

                    if (trimmed === '') {
                        errorEl.textContent = 'Alasan penolakan wajib diisi.';
                        errorEl.classList.remove('hidden');
                        input?.focus();
                        return;
                    }

                    if (Array.from(trimmed).length > 2000) {
                        errorEl.textContent = 'Alasan penolakan maksimal 2000 karakter.';
                        errorEl.classList.remove('hidden');
                        input?.focus();
                        return;
                    }

                    errorEl.textContent = '';
                    errorEl.classList.add('hidden');

                    const confirmed = await workflowConfirm(
                        'Konfirmasi Penolakan',
                        'Apakah Anda yakin ingin menolak pengajuan ini beserta alasan penolakan?',
                        'Ya, Tolak',
                        '#DC2626'
                    );

                    if (!confirmed) {
                        return;
                    }

                    isProcessingWorkflow = true;
                    if (btn) btn.disabled = true;
                    if (label) label.textContent = 'Menolak...';

                    try {
                        const response = await fetch(workflowRejectUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ alasan_penolakan: trimmed }),
                        });

                        const payload = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            const msg = extractWorkflowError(payload, 'Gagal menolak pengajuan.');
                            errorEl.textContent = msg;
                            errorEl.classList.remove('hidden');
                            await workflowAlert('error', 'Gagal', msg);
                            return;
                        }

                        await workflowAlert('success', 'Berhasil', payload.message || 'Pengajuan telah ditolak.');
                        window.location.reload();
                    } catch (err) {
                        await workflowAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat menolak pengajuan.');
                    } finally {
                        isProcessingWorkflow = false;
                        if (btn) btn.disabled = false;
                        if (label) label.textContent = 'Konfirmasi Tolak';
                    }
                });
            }
        })();
    </script>
@endif
