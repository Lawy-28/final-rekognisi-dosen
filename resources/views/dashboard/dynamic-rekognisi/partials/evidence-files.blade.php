@php
    $fileStoreUrl = route('dynamic-rekognisi.files.store', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
    ]);
    $fileDestroyTemplate = route('dynamic-rekognisi.files.destroy', [
        'slug' => $definition->slug,
        'submission' => $submission->id,
        'file' => 0,
    ]);
    $remainingFileSlots = max(0, (int) $maxEvidenceFiles - count($evidenceFiles));
@endphp

<!-- Bagian Bukti Rekognisi Dinamis di dalam Card Utama Kiri (persis pola detail-rekognisi.blade.php:526-555) -->
<div class="space-y-4"
    id="dynamicEvidenceCard"
    x-data="{ openUploadForm: false }">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-gray-900">Bukti Rekognisi</h2>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                {{ count($evidenceFiles) }} / {{ (int) $maxEvidenceFiles }}
            </span>
        </div>

        @if ($canManageFiles && $remainingFileSlots > 0)
            <button type="button" id="btnToggleDynamicEvidenceUpload"
                @click="openUploadForm = !openUploadForm"
                class="flex items-center gap-2 text-[#48A6A7] px-2 py-1 hover:text-[#006A71] transition duration-300 hover:underline font-medium text-sm bg-transparent border-0 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                </svg>
                <span>Unggah Bukti</span>
            </button>
        @endif
    </div>

    <p class="text-sm text-gray-500" style="margin-top: 4px;">
        Unggah bukti rekognisi yang telah dilakukan. Pastikan file yang diunggah sesuai dengan format yang ditentukan.
    </p>

    @if ($canManageFiles)
        <div x-show="openUploadForm" style="display: none;"
            class="rounded-xl border border-gray-200 bg-gray-50 p-4">
            <form id="dynamicEvidenceUploadForm" method="POST" action="{{ $fileStoreUrl }}"
                enctype="multipart/form-data" class="space-y-3" novalidate>
                @csrf
                <div>
                    <label for="dynamicEvidenceFilesInput" class="block text-xs font-semibold text-gray-700 mb-1">
                        Pilih Berkas Bukti (PDF, JPG, JPEG, PNG — Maks. 5 MB per berkas)
                    </label>
                    <input type="file" id="dynamicEvidenceFilesInput" name="files[]" multiple
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#E0F4F5] file:text-[#006A71] hover:file:bg-[#cdebed] border border-gray-300 rounded-lg bg-white p-1.5" />
                    <p class="text-[11px] text-gray-500 mt-1">
                        Sisa kuota: {{ $remainingFileSlots }} berkas (maksimal {{ (int) $maxEvidenceFiles }} berkas aktif).
                    </p>
                    <p id="dynamicEvidenceUploadError" class="text-xs text-red-600 mt-1 hidden" role="alert"></p>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="openUploadForm = false"
                        class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitDynamicEvidenceUpload"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-1.5 rounded-lg bg-[#006A71] text-white text-xs font-semibold hover:bg-[#005157] disabled:opacity-60 disabled:cursor-not-allowed transition">
                        <span id="btnSubmitDynamicEvidenceUploadLabel">Unggah Berkas</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="space-y-3" id="dynamicEvidenceList">
        @forelse ($evidenceFiles as $file)
            @php
                $previewUrl = route('dynamic-rekognisi.files.preview', [
                    'slug' => $definition->slug,
                    'submission' => $submission->id,
                    'file' => $file['id'],
                ]);
                $downloadUrl = route('dynamic-rekognisi.files.download', [
                    'slug' => $definition->slug,
                    'submission' => $submission->id,
                    'file' => $file['id'],
                ]);
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl bg-gray-50 border border-gray-200 p-4"
                data-evidence-file-id="{{ (int) $file['id'] }}">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="shrink-0 inline-flex items-center justify-center px-2 py-1 rounded-lg text-[11px] font-bold bg-[#E0F4F5] text-[#006A71] border border-[#9ACBD0]">
                        {{ $file['type_label'] }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900 break-all">{{ $file['nama_file'] }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $file['size_formatted'] }} • Diunggah oleh {{ $file['uploader_name'] }} • {{ $file['uploaded_at'] }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if ($file['is_previewable'])
                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer"
                            aria-label="Pratinjau {{ $file['nama_file'] }}"
                            class="inline-flex items-center px-3 py-1 rounded-lg border border-[#006A71] text-xs font-semibold text-[#006A71] bg-white hover:bg-[#E0F4F5] transition">
                            Preview
                        </a>
                    @endif

                    <a href="{{ $downloadUrl }}"
                        aria-label="Unduh {{ $file['nama_file'] }}"
                        class="inline-flex items-center px-3 py-1 rounded-lg bg-[#48A6A7] text-xs font-semibold text-white hover:bg-[#006A71] transition">
                        Download
                    </a>

                    @if ($canManageFiles)
                        <button type="button"
                            onclick="deleteDynamicEvidenceFile({{ (int) $file['id'] }})"
                            aria-label="Hapus Bukti"
                            style="border: 1px solid #fecaca;"
                            class="inline-flex items-center px-3 py-1 rounded-lg bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                            Hapus
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50/70 p-6 text-center text-xs text-gray-500">
                Belum ada berkas bukti yang diunggah.
            </div>
        @endforelse
    </div>
</div>

@if ($canManageFiles)
    <script>
        (function () {
            const csrfToken = @json(csrf_token());
            const fileStoreUrl = @json($fileStoreUrl);
            const fileDestroyTemplate = @json($fileDestroyTemplate);
            const remainingSlots = @json($remainingFileSlots);
            const maxBytes = 5 * 1024 * 1024;

            let isUploadingEvidence = false;
            const inFlightEvidenceDeletes = new Set();

            function extractEvidenceError(payload, fallback) {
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

            function evidenceAlert(icon, title, text) {
                if (typeof Swal !== 'undefined') {
                    return Swal.fire({ icon, title, text });
                }
                window.alert(title + ': ' + text);
                return Promise.resolve();
            }

            function evidenceConfirmDelete() {
                if (typeof Swal !== 'undefined') {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Konfirmasi Hapus Bukti',
                        text: 'Apakah Anda yakin ingin menghapus berkas bukti ini dari daftar pengajuan?',
                        showCancelButton: true,
                        confirmButtonColor: '#DC2626',
                        cancelButtonColor: '#6B7280',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal',
                    }).then((res) => Boolean(res.isConfirmed));
                }
                return Promise.resolve(window.confirm('Apakah Anda yakin ingin menghapus berkas bukti ini?'));
            }

            const uploadForm = document.getElementById('dynamicEvidenceUploadForm');
            if (uploadForm) {
                uploadForm.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (isUploadingEvidence) {
                        return;
                    }

                    const fileInput = document.getElementById('dynamicEvidenceFilesInput');
                    const errorEl = document.getElementById('dynamicEvidenceUploadError');
                    const submitBtn = document.getElementById('btnSubmitDynamicEvidenceUpload');
                    const submitLabel = document.getElementById('btnSubmitDynamicEvidenceUploadLabel');
                    const selected = fileInput && fileInput.files ? Array.from(fileInput.files) : [];

                    if (selected.length === 0) {
                        errorEl.textContent = 'Silakan pilih minimal satu berkas bukti.';
                        errorEl.classList.remove('hidden');
                        return;
                    }

                    if (selected.length > remainingSlots) {
                        errorEl.textContent = 'Jumlah berkas melebihi sisa kuota (' + remainingSlots + ' berkas).';
                        errorEl.classList.remove('hidden');
                        return;
                    }

                    for (const f of selected) {
                        if (f.size > maxBytes) {
                            errorEl.textContent = 'Ukuran berkas maksimal 5 MB per file.';
                            errorEl.classList.remove('hidden');
                            return;
                        }
                    }

                    errorEl.textContent = '';
                    errorEl.classList.add('hidden');
                    isUploadingEvidence = true;
                    submitBtn.disabled = true;
                    submitLabel.textContent = 'Mengunggah...';

                    try {
                        const formData = new FormData();
                        selected.forEach((f) => formData.append('files[]', f));

                        const response = await fetch(fileStoreUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: formData,
                        });

                        const payload = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            const msg = extractEvidenceError(payload, 'Gagal mengunggah berkas bukti.');
                            errorEl.textContent = msg;
                            errorEl.classList.remove('hidden');
                            await evidenceAlert('error', 'Gagal', msg);
                            return;
                        }

                        await evidenceAlert('success', 'Berhasil', payload.message || 'Berkas bukti berhasil diunggah.');
                        window.location.reload();
                    } catch (err) {
                        await evidenceAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat mengunggah berkas.');
                    } finally {
                        isUploadingEvidence = false;
                        submitBtn.disabled = false;
                        submitLabel.textContent = 'Unggah Berkas';
                    }
                });
            }

            window.deleteDynamicEvidenceFile = async function (fileId) {
                if (inFlightEvidenceDeletes.has(fileId)) {
                    return;
                }

                const confirmed = await evidenceConfirmDelete();
                if (!confirmed) {
                    return;
                }

                inFlightEvidenceDeletes.add(fileId);
                try {
                    const url = fileDestroyTemplate.replace(/\/0$/, '/' + encodeURIComponent(fileId));
                    const response = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        await evidenceAlert('error', 'Gagal', extractEvidenceError(payload, 'Gagal menghapus berkas bukti.'));
                        return;
                    }

                    await evidenceAlert('success', 'Berhasil', payload.message || 'Berkas bukti berhasil dihapus.');
                    window.location.reload();
                } catch (err) {
                    await evidenceAlert('error', 'Gagal', 'Terjadi kesalahan jaringan saat menghapus berkas.');
                } finally {
                    inFlightEvidenceDeletes.delete(fileId);
                }
            };
        })();
    </script>
@endif
