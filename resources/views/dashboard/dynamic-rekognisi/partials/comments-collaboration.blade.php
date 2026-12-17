@php
    $commentStoreUrl = route('dynamic-rekognisi.comments.store', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
    ]);
    $commentDestroyTemplate = route('dynamic-rekognisi.comments.destroy', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
        'comment' => 0,
    ]);
    $collaboratorStoreUrl = route('dynamic-rekognisi.collaborators.store', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
    ]);
    $collaboratorDestroyTemplate = route('dynamic-rekognisi.collaborators.destroy', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
        'collaborator' => 0,
    ]);
@endphp

<!-- Kartu Komentar (mengikuti persis card Komentar Legacy) -->
<div class="bg-white w-full p-4 shadow rounded space-y-4" x-data="{ openCommentForm: false, commentText: '', maxLen: 2000 }">
    <div class="flex items-center justify-between gap-2">
        <p class="text-gray-900 font-semibold">Komentar</p>

        @if ($canAddComment)
            <div class="relative group">
                <button type="button" id="btnToggleDynamicCommentForm"
                    @click="openCommentForm = !openCommentForm"
                    aria-label="Tambah Komentar"
                    class="flex items-center justify-center w-10 h-10 bg-transparent border-0 cursor-pointer transition">
                    <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                        fill="currentColor" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="M5 12h14m-7 7V5" />
                    </svg>
                </button>
                <span
                    class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200">
                    Tambah Komentar
                </span>
            </div>
        @endif
    </div>

    @if ($canAddComment)
        <div x-show="openCommentForm" x-cloak class="rounded-xl border border-gray-200 bg-gray-50 p-4">
            <form id="dynamicCommentForm" method="POST" action="{{ $commentStoreUrl }}" class="space-y-3" novalidate>
                @csrf
                <div>
                    <label for="dynamicCommentInput" class="block text-xs font-semibold text-gray-700 mb-1">
                        Tulis Komentar
                    </label>
                    <textarea id="dynamicCommentInput" name="komentar" rows="3" maxlength="2000"
                        x-model="commentText"
                        placeholder="Tulis catatan atau komentar verifikasi..."
                        class="w-full rounded-lg border border-gray-300 bg-white p-2.5 text-sm text-gray-800 focus:border-[#006A71] focus:ring-[#006A71]"></textarea>
                    <div class="flex items-center justify-between mt-1">
                        <p id="dynamicCommentError" class="text-xs text-red-600 hidden" role="alert"></p>
                        <p class="text-[11px] text-gray-500 ml-auto">
                            <span x-text="commentText.length">0</span> / 2000
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="openCommentForm = false"
                        class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitDynamicComment"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#006A71] text-white text-xs font-semibold hover:bg-[#005157] disabled:opacity-60 disabled:cursor-not-allowed transition">
                        <span id="btnSubmitDynamicCommentLabel">Kirim Komentar</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="space-y-3 max-h-96 overflow-y-auto pr-1" id="dynamicCommentsList">
        @forelse ($comments as $comment)
            <div class="rounded-xl bg-gray-50 border border-gray-200 p-4 space-y-2" data-comment-id="{{ (int) $comment->id }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-comment-avatar :foto="$comment->foto_profile" :nama="$comment->nama_lengkap" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 truncate">{{ $comment->nama_lengkap }}</p>
                            <p class="text-[11px] text-gray-500">
                                {{ $comment->created_at?->format('d M Y, H:i') ?? '-' }}
                            </p>
                        </div>
                    </div>

                    @if ($canDeleteComment && !$comment->isWorkflowLog())
                        <x-comment-actions onclick="deleteDynamicComment({{ (int) $comment->id }})" />
                    @endif
                </div>

                <p class="text-sm text-gray-800 whitespace-pre-line break-words">{{ $comment->komentar }}</p>
            </div>
        @empty
            <div class="text-center text-xs text-gray-500 py-4">
                Belum ada komentar.
            </div>
        @endforelse
    </div>
</div>

<!-- Kartu Kolaborasi (mengikuti persis card Kolaborasi Legacy) -->
<div class="bg-white w-full p-4 shadow rounded space-y-4" x-data="{ openCollabForm: false }">
    <div class="flex items-center justify-between gap-2">
        <p class="text-gray-900 font-semibold">Kolaborasi</p>

        @if ($canManageCollaborators)
            <div class="relative group">
                <button type="button" id="btnToggleDynamicCollaboratorForm"
                    @click="openCollabForm = !openCollabForm"
                    aria-label="Tambah Kolaborator"
                    class="flex items-center justify-center w-10 h-10 bg-transparent border-0 cursor-pointer transition">
                    <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                        fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M9 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm-2 9a4 4 0 0 0-4 4v1a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-1a4 4 0 0 0-4-4H7Zm8-1a1 1 0 0 1 1-1h1v-1a1 1 0 1 1 2 0v1h1a1 1 0 1 1 0 2h-1v1a1 1 0 1 1-2 0v-1h-1a1 1 0 0 1-1-1Z"
                            clip-rule="evenodd" />
                    </svg>
                </button>
                <span
                    class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 pointer-events-none transition-all duration-200">
                    Tambah Kolaborasi
                </span>
            </div>
        @endif
    </div>

    @if ($canManageCollaborators)
        <div x-show="openCollabForm" x-cloak class="rounded-xl border border-gray-200 bg-gray-50 p-4">
            <form id="dynamicCollaboratorForm" method="POST" action="{{ $collaboratorStoreUrl }}" class="space-y-3" novalidate>
                @csrf
                <div>
                    <label for="dynamicCollaboratorSelect" class="block text-xs font-semibold text-gray-700 mb-1">
                        Pilih Dosen Kolaborator
                    </label>
                    <select id="dynamicCollaboratorSelect" name="dosen_id"
                        class="w-full rounded-lg border border-gray-300 bg-white p-2.5 text-sm text-gray-800 focus:border-[#006A71] focus:ring-[#006A71]">
                        <option value="">-- Pilih Dosen --</option>
                        @foreach ($availableCollaboratorDosens as $dosenOption)
                            <option value="{{ (int) $dosenOption->id }}">{{ $dosenOption->nama_lengkap }}</option>
                        @endforeach
                    </select>
                    <p id="dynamicCollaboratorError" class="text-xs text-red-600 mt-1 hidden" role="alert"></p>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="openCollabForm = false"
                        class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitDynamicCollaborator"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#006A71] text-white text-xs font-semibold hover:bg-[#005157] disabled:opacity-60 disabled:cursor-not-allowed transition">
                        <span id="btnSubmitDynamicCollaboratorLabel">Tambah Kolaborator</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <x-kolaborator-claim-banner module="dynamic" :kolaborator="$collaborators" :owner-name="$submission->nama_dosen ?? '-'" />

    <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1" id="dynamicCollaboratorsList">
        @forelse ($collaborators as $collab)
            <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 border border-gray-200 p-3" data-collaborator-id="{{ (int) $collab->id }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <x-comment-avatar :foto="$collab->dosen?->foto_profile" :nama="$collab->dosen?->nama_lengkap ?? 'Pengguna'" />
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0;">
                        <p class="text-sm font-medium text-gray-800 truncate" style="margin: 0;">
                            {{ $collab->dosen?->nama_lengkap ?? '-' }}
                        </p>
                        <x-kolaborator-claim-badge :status="$collab->claim_status ?? 'claimed'" :note="$collab->claim_note ?? null" />
                    </div>
                </div>

                @if ($canManageCollaborators)
                    <button type="button"
                        onclick="deleteDynamicCollaborator({{ (int) $collab->id }})"
                        aria-label="Hapus Kolaborator"
                        class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full text-red-500 hover:bg-red-50 hover:text-red-600 transition">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                clip-rule="evenodd" />
                        </svg>
                    </button>
                @endif
            </div>
        @empty
            <div class="text-center text-xs text-gray-500 py-4">
                Belum ada kolaborator.
            </div>
        @endforelse
    </div>
</div>

<script>
    (function () {
        const csrfToken = @json(csrf_token());
        const commentStoreUrl = @json($commentStoreUrl);
        const commentDestroyTemplate = @json($commentDestroyTemplate);
        const collaboratorStoreUrl = @json($collaboratorStoreUrl);
        const collaboratorDestroyTemplate = @json($collaboratorDestroyTemplate);

        let isSubmittingComment = false;
        let isSubmittingCollaborator = false;
        const inFlightDeletes = new Set();

        function extractErrorMessage(payload, fallback) {
            if (payload && payload.errors) {
                const firstKey = Object.keys(payload.errors)[0];
                if (firstKey && Array.isArray(payload.errors[firstKey]) && payload.errors[firstKey][0]) {
                    return payload.errors[firstKey][0];
                }
            }
            if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
                return payload.message;
            }
            if (payload && typeof payload.error === 'string' && payload.error.trim() !== '') {
                return payload.error;
            }
            return fallback;
        }

        function showAlert(icon, title, text) {
            if (typeof Swal !== 'undefined') {
                return Swal.fire({ icon, title, text });
            }
            window.alert(title + ': ' + text);
            return Promise.resolve();
        }

        function confirmDeleteDialog(text) {
            if (typeof Swal !== 'undefined') {
                return Swal.fire({
                    icon: 'warning',
                    title: 'Konfirmasi Hapus',
                    text,
                    showCancelButton: true,
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                }).then((res) => Boolean(res.isConfirmed));
            }
            return Promise.resolve(window.confirm(text));
        }

        const commentForm = document.getElementById('dynamicCommentForm');
        if (commentForm) {
            commentForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (isSubmittingComment) {
                    return;
                }

                const input = document.getElementById('dynamicCommentInput');
                const errorEl = document.getElementById('dynamicCommentError');
                const submitBtn = document.getElementById('btnSubmitDynamicComment');
                const submitLabel = document.getElementById('btnSubmitDynamicCommentLabel');
                const trimmed = (input?.value || '').trim();

                if (trimmed === '') {
                    errorEl.textContent = 'Komentar wajib diisi.';
                    errorEl.classList.remove('hidden');
                    input?.focus();
                    return;
                }

                if (trimmed.length > 2000) {
                    errorEl.textContent = 'Komentar maksimal 2000 karakter.';
                    errorEl.classList.remove('hidden');
                    input?.focus();
                    return;
                }

                errorEl.textContent = '';
                errorEl.classList.add('hidden');
                isSubmittingComment = true;
                submitBtn.disabled = true;
                submitLabel.textContent = 'Mengirim...';

                try {
                    const response = await fetch(commentStoreUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ komentar: trimmed }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const msg = extractErrorMessage(payload, 'Gagal menambahkan komentar.');
                        errorEl.textContent = msg;
                        errorEl.classList.remove('hidden');
                        await showAlert('error', 'Gagal', msg);
                        return;
                    }

                    await showAlert('success', 'Berhasil', payload.message || 'Komentar berhasil ditambahkan.');
                    window.location.reload();
                } catch (err) {
                    await showAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat mengirim komentar.');
                } finally {
                    isSubmittingComment = false;
                    submitBtn.disabled = false;
                    submitLabel.textContent = 'Kirim Komentar';
                }
            });
        }

        const collabForm = document.getElementById('dynamicCollaboratorForm');
        if (collabForm) {
            collabForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (isSubmittingCollaborator) {
                    return;
                }

                const select = document.getElementById('dynamicCollaboratorSelect');
                const errorEl = document.getElementById('dynamicCollaboratorError');
                const submitBtn = document.getElementById('btnSubmitDynamicCollaborator');
                const submitLabel = document.getElementById('btnSubmitDynamicCollaboratorLabel');
                const dosenId = parseInt(select?.value || '', 10);

                if (!Number.isInteger(dosenId) || dosenId <= 0) {
                    errorEl.textContent = 'Silakan pilih dosen kolaborator terlebih dahulu.';
                    errorEl.classList.remove('hidden');
                    select?.focus();
                    return;
                }

                errorEl.textContent = '';
                errorEl.classList.add('hidden');
                isSubmittingCollaborator = true;
                submitBtn.disabled = true;
                submitLabel.textContent = 'Menambahkan...';

                try {
                    const response = await fetch(collaboratorStoreUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ dosen_id: dosenId }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const msg = extractErrorMessage(payload, 'Gagal menambahkan kolaborator.');
                        errorEl.textContent = msg;
                        errorEl.classList.remove('hidden');
                        await showAlert('error', 'Gagal', msg);
                        return;
                    }

                    await showAlert('success', 'Berhasil', payload.message || 'Kolaborator berhasil ditambahkan.');
                    window.location.reload();
                } catch (err) {
                    await showAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat menambahkan kolaborator.');
                } finally {
                    isSubmittingCollaborator = false;
                    submitBtn.disabled = false;
                    submitLabel.textContent = 'Tambah Kolaborator';
                }
            });
        }

        window.deleteDynamicComment = async function (commentId) {
            const key = 'comment-' + commentId;
            if (inFlightDeletes.has(key)) {
                return;
            }

            const confirmed = await confirmDeleteDialog('Apakah Anda yakin ingin menghapus komentar ini?');
            if (!confirmed) {
                return;
            }

            inFlightDeletes.add(key);
            try {
                const url = commentDestroyTemplate.replace(/\/0$/, '/' + encodeURIComponent(commentId));
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    await showAlert('error', 'Gagal', extractErrorMessage(payload, 'Gagal menghapus komentar.'));
                    return;
                }

                await showAlert('success', 'Berhasil', payload.message || 'Komentar berhasil dihapus.');
                window.location.reload();
            } catch (err) {
                await showAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat menghapus komentar.');
            } finally {
                inFlightDeletes.delete(key);
            }
        };

        window.deleteDynamicCollaborator = async function (collaboratorId) {
            const key = 'collab-' + collaboratorId;
            if (inFlightDeletes.has(key)) {
                return;
            }

            const confirmed = await confirmDeleteDialog('Apakah Anda yakin ingin menghapus kolaborator ini?');
            if (!confirmed) {
                return;
            }

            inFlightDeletes.add(key);
            try {
                const url = collaboratorDestroyTemplate.replace(/\/0$/, '/' + encodeURIComponent(collaboratorId));
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    await showAlert('error', 'Gagal', extractErrorMessage(payload, 'Gagal menghapus kolaborator.'));
                    return;
                }

                await showAlert('success', 'Berhasil', payload.message || 'Kolaborator berhasil dihapus.');
                window.location.reload();
            } catch (err) {
                await showAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat menghapus kolaborator.');
            } finally {
                inFlightDeletes.delete(key);
            }
        };
    })();
</script>
