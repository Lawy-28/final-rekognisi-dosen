<style>
    .cs-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 60;
        background-color: rgba(15, 23, 42, 0.56);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        overflow-y: auto;
    }

    .cs-modal-overlay.is-open {
        display: flex;
    }

    .cs-modal-card {
        width: 100%;
        max-width: 560px;
        max-height: 90vh;
        background: #FFFFFF;
        border-radius: 20px;
        border: 1px solid rgba(15, 23, 42, 0.08);
        box-shadow: 0 24px 52px -12px rgba(15, 23, 42, 0.28);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .cs-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 15px;
        background: linear-gradient(135deg, #F0F9FA 0%, #FFFFFF 100%);
        border-bottom: 1px solid #E2E8F0;
    }

    .cs-modal-title {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #006A71;
        line-height: 1.3;
    }

    .cs-modal-subtitle {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #64748B;
        line-height: 1.45;
    }

    .cs-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 9999px;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        color: #64748B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .cs-modal-close:hover {
        background: #F1F5F9;
        color: #0F172A;
    }

    .cs-modal-body {
        padding: 18px 22px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .cs-field-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;
    }

    .cs-field-label {
        font-size: 13px;
        font-weight: 600;
        color: #1E293B;
    }

    .cs-counter-badge {
        font-size: 12px;
        font-weight: 600;
        color: #006A71;
        background: #E6F4F4;
        padding: 2px 9px;
        border-radius: 9999px;
    }

    .cs-counter-badge.is-over {
        background: #FEE2E2;
        color: #B91C1C;
    }

    .cs-photo-gallery {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: center;
        gap: 12px;
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        padding: 2px 2px 6px;
        -webkit-overflow-scrolling: touch;
        scroll-behavior: smooth;
        scrollbar-width: thin;
        scrollbar-color: #CBD5E1 transparent;
    }

    .cs-photo-gallery::-webkit-scrollbar {
        height: 5px;
    }

    .cs-photo-gallery::-webkit-scrollbar-track {
        background: transparent;
    }

    .cs-photo-gallery::-webkit-scrollbar-thumb {
        background-color: #CBD5E1;
        border-radius: 9999px;
    }

    .cs-photo-tile-add {
        flex: 0 0 auto;
        width: 112px;
        height: 112px;
        min-width: 112px;
        min-height: 112px;
        aspect-ratio: 1 / 1;
        border-radius: 14px;
        border: 1.5px dashed #48A6A7;
        background: #F0F9FA;
        color: #006A71;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        cursor: pointer;
        transition: background-color 0.16s ease, border-color 0.16s ease, transform 0.16s ease;
    }

    .cs-photo-tile-add:hover:not(:disabled) {
        background: #E0F4F5;
        border-color: #006A71;
        transform: translateY(-1px);
    }

    .cs-photo-tile-add:focus-visible {
        outline: 2px solid #006A71;
        outline-offset: 2px;
    }

    .cs-photo-tile-add:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .cs-photo-tile-add-label {
        font-size: 11px;
        font-weight: 600;
        color: #006A71;
        line-height: 1.2;
    }

    .cs-photo-hint {
        font-size: 11.5px;
        color: #64748B;
        margin: 6px 0 0;
    }

    .cs-photo-status {
        display: none;
        align-items: center;
        gap: 6px;
        margin-top: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #006A71;
    }

    .cs-photo-status.is-visible {
        display: inline-flex;
    }

    .cs-photo-item {
        position: relative;
        flex: 0 0 auto;
        width: 112px;
        height: 112px;
        min-width: 112px;
        min-height: 112px;
        aspect-ratio: 1 / 1;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
    }

    .cs-photo-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .cs-photo-preview-btn {
        position: absolute;
        inset: 0;
        z-index: 1;
        border: none;
        padding: 0;
        background: rgba(15, 23, 42, 0.18);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.16s ease;
    }

    .cs-photo-item:hover .cs-photo-preview-btn,
    .cs-photo-preview-btn:focus-visible {
        background: rgba(15, 23, 42, 0.36);
    }

    .cs-photo-preview-btn:focus-visible {
        outline: 2px solid #FFFFFF;
        outline-offset: -3px;
    }

    .cs-photo-eye-pill {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.62);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.28);
        transition: transform 0.16s ease, background-color 0.16s ease;
    }

    .cs-photo-item:hover .cs-photo-eye-pill {
        background: rgba(0, 106, 113, 0.92);
        transform: scale(1.06);
    }

    .cs-photo-remove-btn {
        position: absolute;
        top: 6px;
        right: 6px;
        z-index: 2;
        width: 24px;
        height: 24px;
        border-radius: 9999px;
        border: 1.5px solid rgba(255, 255, 255, 0.85);
        background: rgba(15, 23, 42, 0.78);
        color: #FFFFFF;
        font-size: 14px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }

    .cs-photo-remove-btn:hover {
        background: #DC2626;
        transform: scale(1.06);
    }

    .cs-lightbox-overlay {
        position: fixed;
        inset: 0;
        z-index: 75;
        background-color: rgba(15, 23, 42, 0.82);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .cs-lightbox-overlay.is-open {
        display: flex;
    }

    .cs-lightbox-dialog {
        width: 100%;
        max-width: 780px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
    }

    .cs-lightbox-bar {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        color: #FFFFFF;
        padding: 0 4px;
    }

    .cs-lightbox-caption {
        margin: 0;
        font-size: 13.5px;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .cs-lightbox-close {
        width: 36px;
        height: 36px;
        border-radius: 9999px;
        border: none;
        background: rgba(255, 255, 255, 0.16);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease;
    }

    .cs-lightbox-close:hover {
        background: rgba(255, 255, 255, 0.28);
    }

    .cs-lightbox-img {
        max-width: 100%;
        max-height: 78vh;
        width: auto;
        height: auto;
        object-fit: contain;
        border-radius: 14px;
        background: #FFFFFF;
        box-shadow: 0 24px 48px rgba(0, 0, 0, 0.4);
    }

    @media (max-width: 480px) {
        .cs-modal-body {
            padding: 16px;
        }
        .cs-photo-tile-add,
        .cs-photo-item {
            width: 96px;
            height: 96px;
            min-width: 96px;
            min-height: 96px;
            border-radius: 12px;
        }
        .cs-photo-eye-pill {
            width: 30px;
            height: 30px;
        }
        .cs-photo-remove-btn {
            width: 24px;
            height: 24px;
        }
    }

    .cs-textarea {
        width: 100%;
        min-height: 130px;
        resize: vertical;
        border-radius: 12px;
        border: 1px solid #CBD5E1;
        background: #F8FAFC;
        padding: 11px 13px;
        font-size: 13.5px;
        color: #0F172A;
        line-height: 1.55;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .cs-textarea:focus {
        outline: none;
        background: #FFFFFF;
        border-color: #48A6A7;
        box-shadow: 0 0 0 3px rgba(72, 166, 167, 0.18);
    }

    .cs-error-text {
        margin: 6px 0 0;
        font-size: 12px;
        color: #DC2626;
        display: none;
    }

    .cs-error-text.is-visible {
        display: block;
    }

    .cs-modal-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 22px;
        background: #F8FAFC;
        border-top: 1px solid #E2E8F0;
    }

    .cs-btn-cancel {
        padding: 9px 16px;
        border-radius: 10px;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .cs-btn-cancel:hover:not(:disabled) {
        background: #F1F5F9;
    }

    .cs-btn-submit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 18px;
        border-radius: 10px;
        border: none;
        background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%);
        color: #FFFFFF;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 106, 113, 0.25);
        transition: opacity 0.15s ease, transform 0.15s ease;
    }

    .cs-btn-submit:hover:not(:disabled) {
        opacity: 0.94;
        transform: translateY(-1px);
    }

    .cs-btn-submit:disabled {
        opacity: 0.65;
        cursor: not-allowed;
        transform: none;
    }
</style>

<div id="csReportModal" class="cs-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="csReportModalTitle" aria-hidden="true">
    <div class="cs-modal-card" onclick="event.stopPropagation()">
        <div class="cs-modal-header">
            <div>
                <h3 id="csReportModalTitle" class="cs-modal-title">Customer Service — Laporan &amp; Saran</h3>
                <p class="cs-modal-subtitle">Sampaikan saran pengembangan atau laporkan bug/kendala yang Anda temukan.</p>
            </div>
            <button type="button" id="csCloseModalBtn" class="cs-modal-close" aria-label="Tutup modal Laporan dan Saran">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="csReportForm" novalidate>
            <div class="cs-modal-body">
                <!-- Upload Foto Bukti (Gallery Thumbnail Persegi 1:1, maks. 5 foto) -->
                <div>
                    <div class="cs-field-header">
                        <label class="cs-field-label">Foto Bukti <span style="font-weight: 400; color: #64748B;">(Opsional, maks. 5 foto)</span></label>
                        <span id="csPhotoCountBadge" class="cs-counter-badge">0/5</span>
                    </div>

                    <input type="file" id="csPhotoInput" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" class="hidden" />

                    <div id="csPhotoPreviewGrid" class="cs-photo-gallery" aria-label="Galeri foto bukti">
                        <button type="button" id="csAddPhotoBtn" class="cs-photo-tile-add" aria-label="Tambah foto bukti">
                            <svg style="width: 26px; height: 26px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="cs-photo-tile-add-label">Tambah</span>
                        </button>
                    </div>

                    <p class="cs-photo-hint">Format: PNG, JPG, JPEG, WEBP (maks. 5 MB/foto • foto besar dikompres otomatis)</p>
                    <p id="csPhotoCompressingStatus" class="cs-photo-status" role="status" aria-live="polite">
                        <span>Mengompresi foto agar siap diunggah...</span>
                    </p>
                    <p id="csPhotoError" class="cs-error-text" role="alert"></p>
                </div>

                <!-- Deskripsi Masalah atau Saran -->
                <div>
                    <div class="cs-field-header">
                        <label for="csDescriptionInput" class="cs-field-label">Deskripsi Masalah atau Saran <span style="color: #DC2626;">*</span></label>
                        <span id="csCharCounter" class="cs-counter-badge">0/500 karakter</span>
                    </div>

                    <textarea id="csDescriptionInput"
                        name="description"
                        class="cs-textarea"
                        placeholder="Jelaskan saran Anda atau kronologi kendala yang dialami..."
                        required></textarea>
                    <p id="csDescriptionError" class="cs-error-text" role="alert"></p>
                </div>
            </div>

            <div class="cs-modal-footer">
                <button type="button" id="csCancelBtn" class="cs-btn-cancel">Batal</button>
                <button type="submit" id="csSubmitBtn" class="cs-btn-submit">
                    <span id="csSubmitBtnText">Kirim Laporan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Lightbox Preview Foto Terpilih (sebelum kirim) -->
<div id="csPhotoLightbox" class="cs-lightbox-overlay" role="dialog" aria-modal="true" aria-labelledby="csLightboxCaption" aria-hidden="true">
    <div class="cs-lightbox-dialog" onclick="event.stopPropagation()">
        <div class="cs-lightbox-bar">
            <p id="csLightboxCaption" class="cs-lightbox-caption"></p>
            <button type="button" id="csClosePhotoLightboxBtn" class="cs-lightbox-close" aria-label="Tutup preview foto">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <img id="csLightboxImg" class="cs-lightbox-img" src="about:blank" alt="Preview foto terpilih" />
    </div>
</div>

<script>
    (function () {
        var MAX_PHOTOS = 5;
        var MAX_PHOTO_BYTES = 5 * 1024 * 1024;
        var TARGET_COMPRESSED_BYTES = Math.floor(1.2 * 1024 * 1024); // ~1,2 MB target ideal per foto
        var MAX_ACCEPTABLE_COMPRESSED_BYTES = Math.floor(1.8 * 1024 * 1024); // batas aman di bawah 2 MB
        var MAX_TOTAL_BYTES = 6 * 1024 * 1024; // ~6 MB target total 5 foto
        var MAX_CHARS = 500;
        var ALLOWED_EXTS = ['png', 'jpg', 'jpeg', 'webp'];
        var ALLOWED_MIMES = ['image/png', 'image/jpeg', 'image/webp'];

        var modal = document.getElementById('csReportModal');
        var form = document.getElementById('csReportForm');
        var closeBtn = document.getElementById('csCloseModalBtn');
        var cancelBtn = document.getElementById('csCancelBtn');
        var submitBtn = document.getElementById('csSubmitBtn');
        var submitBtnText = document.getElementById('csSubmitBtnText');
        var photoInput = document.getElementById('csPhotoInput');
        var addPhotoBtn = document.getElementById('csAddPhotoBtn');
        var photoCountBadge = document.getElementById('csPhotoCountBadge');
        var photoError = document.getElementById('csPhotoError');
        var photoCompressingStatus = document.getElementById('csPhotoCompressingStatus');
        var photoGrid = document.getElementById('csPhotoPreviewGrid');
        var descInput = document.getElementById('csDescriptionInput');
        var charCounter = document.getElementById('csCharCounter');
        var descError = document.getElementById('csDescriptionError');
        var photoLightbox = document.getElementById('csPhotoLightbox');
        var lightboxImg = document.getElementById('csLightboxImg');
        var lightboxCaption = document.getElementById('csLightboxCaption');
        var closeLightboxBtn = document.getElementById('csClosePhotoLightboxBtn');

        if (!modal || !form) return;

        var selectedPhotos = [];
        var isSubmitting = false;
        var isCompressing = false;
        var graphemeSegmenter = (typeof Intl !== 'undefined' && typeof Intl.Segmenter === 'function')
            ? new Intl.Segmenter('id', { granularity: 'grapheme' })
            : null;

        function splitGraphemes(text) {
            var normalized = String(text || '').replace(/\r\n?/g, '\n');
            if (normalized === '') return [];
            if (graphemeSegmenter) {
                return Array.from(graphemeSegmenter.segment(normalized), function (seg) {
                    return seg.segment;
                });
            }
            return Array.from(normalized);
        }

        function countCharacters(text) {
            return splitGraphemes(text).length;
        }

        function setError(el, message) {
            if (!el) return;
            if (message) {
                el.textContent = message;
                el.classList.add('is-visible');
            } else {
                el.textContent = '';
                el.classList.remove('is-visible');
            }
        }

        function updateCharCounter(enforceLimit) {
            var graphemes = splitGraphemes(descInput.value);
            if (enforceLimit && graphemes.length > MAX_CHARS) {
                descInput.value = graphemes.slice(0, MAX_CHARS).join('');
                graphemes = graphemes.slice(0, MAX_CHARS);
            }

            var count = graphemes.length;
            charCounter.textContent = count + '/' + MAX_CHARS + ' karakter';
            if (count > MAX_CHARS) {
                charCounter.classList.add('is-over');
                setError(descError, 'Deskripsi melebihi batas maksimal ' + MAX_CHARS + ' karakter (saat ini ' + count + ' karakter).');
            } else {
                charCounter.classList.remove('is-over');
                if (descInput.value.trim() !== '') {
                    setError(descError, '');
                }
            }
            return count;
        }

        function openPhotoLightbox(entry) {
            if (!photoLightbox || !lightboxImg || !entry) return;
            lightboxImg.src = entry.objectUrl;
            lightboxImg.alt = entry.file.name || 'Preview foto terpilih';
            if (lightboxCaption) {
                lightboxCaption.textContent = entry.file.name || 'Preview Foto';
            }
            photoLightbox.classList.add('is-open');
            photoLightbox.setAttribute('aria-hidden', 'false');
            if (closeLightboxBtn) {
                window.setTimeout(function () {
                    closeLightboxBtn.focus();
                }, 0);
            }
        }

        function closePhotoLightbox() {
            if (!photoLightbox) return;
            photoLightbox.classList.remove('is-open');
            photoLightbox.setAttribute('aria-hidden', 'true');
            if (lightboxImg) {
                lightboxImg.src = 'about:blank';
            }
        }

        if (photoLightbox) {
            photoLightbox.addEventListener('click', function (e) {
                if (e.target === photoLightbox) {
                    closePhotoLightbox();
                }
            });
        }
        if (closeLightboxBtn) {
            closeLightboxBtn.addEventListener('click', closePhotoLightbox);
        }

        function renderPhotoPreviews() {
            photoCountBadge.textContent = selectedPhotos.length + '/' + MAX_PHOTOS;

            // Hapus thumbnail lama tanpa menghapus tombol kotak tambah (#csAddPhotoBtn)
            var existingThumbs = photoGrid.querySelectorAll('.cs-photo-item');
            existingThumbs.forEach(function (node) {
                node.remove();
            });

            selectedPhotos.forEach(function (entry, index) {
                var item = document.createElement('div');
                item.className = 'cs-photo-item';

                var img = document.createElement('img');
                img.className = 'cs-photo-thumb';
                img.src = entry.objectUrl;
                img.alt = entry.file.name;
                img.title = entry.file.name;

                var previewBtn = document.createElement('button');
                previewBtn.type = 'button';
                previewBtn.className = 'cs-photo-preview-btn';
                previewBtn.setAttribute('aria-label', 'Preview foto ' + entry.file.name);
                previewBtn.title = 'Lihat preview foto';
                previewBtn.innerHTML = '<span class="cs-photo-eye-pill" aria-hidden="true">' +
                    '<svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">' +
                    '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />' +
                    '<path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />' +
                    '</svg></span>';
                previewBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    openPhotoLightbox(entry);
                });

                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'cs-photo-remove-btn';
                removeBtn.setAttribute('aria-label', 'Hapus foto ' + entry.file.name);
                removeBtn.title = 'Hapus foto';
                removeBtn.textContent = '×';
                removeBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    removePhotoAt(index);
                });

                item.appendChild(img);
                item.appendChild(previewBtn);
                item.appendChild(removeBtn);
                photoGrid.insertBefore(item, addPhotoBtn);
            });

            if (selectedPhotos.length >= MAX_PHOTOS) {
                addPhotoBtn.disabled = true;
                addPhotoBtn.style.display = 'none';
            } else {
                addPhotoBtn.disabled = false;
                addPhotoBtn.style.display = 'inline-flex';
            }
        }

        function removePhotoAt(index) {
            var removed = selectedPhotos.splice(index, 1)[0];
            if (removed && removed.objectUrl) {
                URL.revokeObjectURL(removed.objectUrl);
            }
            setError(photoError, '');
            renderPhotoPreviews();
        }

        function resetFormState() {
            selectedPhotos.forEach(function (entry) {
                if (entry.objectUrl) URL.revokeObjectURL(entry.objectUrl);
            });
            selectedPhotos = [];
            descInput.value = '';
            photoInput.value = '';
            setError(photoError, '');
            setError(descError, '');
            renderPhotoPreviews();
            updateCharCounter(false);
        }

        function setSubmittingState(loading) {
            isSubmitting = loading;
            syncActionButtons();
            submitBtnText.textContent = loading ? 'Mengirim...' : 'Kirim Laporan';
        }

        function setCompressingState(compressing) {
            isCompressing = compressing;
            if (photoCompressingStatus) {
                if (compressing) {
                    photoCompressingStatus.classList.add('is-visible');
                } else {
                    photoCompressingStatus.classList.remove('is-visible');
                }
            }
            syncActionButtons();
        }

        function syncActionButtons() {
            var busy = isSubmitting || isCompressing;
            submitBtn.disabled = busy;
            cancelBtn.disabled = isSubmitting;
            closeBtn.disabled = isSubmitting;
            if (addPhotoBtn) {
                addPhotoBtn.disabled = busy || selectedPhotos.length >= MAX_PHOTOS;
            }
        }

        function getCurrentTotalPhotoBytes() {
            return selectedPhotos.reduce(function (sum, entry) {
                return sum + (entry && entry.file ? entry.file.size : 0);
            }, 0);
        }

        function replaceFileExtension(fileName, newExt) {
            var base = String(fileName || 'foto-bukti').replace(/\.[^/.]+$/, '');
            return (base || 'foto-bukti') + '.' + newExt;
        }

        function extensionForMime(mime) {
            if (mime === 'image/png') return 'png';
            if (mime === 'image/webp') return 'webp';
            return 'jpg';
        }

        function decodeImageSource(file) {
            if (typeof window.createImageBitmap === 'function') {
                return window.createImageBitmap(file).then(function (bitmap) {
                    return {
                        source: bitmap,
                        width: bitmap.width,
                        height: bitmap.height,
                        cleanup: function () {
                            if (typeof bitmap.close === 'function') {
                                bitmap.close();
                            }
                        },
                    };
                });
            }

            return new Promise(function (resolve, reject) {
                var tmpUrl = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    URL.revokeObjectURL(tmpUrl);
                    resolve({
                        source: img,
                        width: img.naturalWidth || img.width,
                        height: img.naturalHeight || img.height,
                        cleanup: function () {},
                    });
                };
                img.onerror = function () {
                    URL.revokeObjectURL(tmpUrl);
                    reject(new Error('Gagal membaca berkas gambar.'));
                };
                img.src = tmpUrl;
            });
        }

        function detectTransparency(decoded) {
            try {
                var sampleMax = 256;
                var scale = Math.min(1, sampleMax / Math.max(decoded.width, decoded.height, 1));
                var sw = Math.max(1, Math.round(decoded.width * scale));
                var sh = Math.max(1, Math.round(decoded.height * scale));
                var canvas = document.createElement('canvas');
                canvas.width = sw;
                canvas.height = sh;
                var ctx = canvas.getContext('2d', { willReadFrequently: true });
                if (!ctx) return false;
                ctx.clearRect(0, 0, sw, sh);
                ctx.drawImage(decoded.source, 0, 0, sw, sh);
                var data = ctx.getImageData(0, 0, sw, sh).data;
                for (var i = 3; i < data.length; i += 4) {
                    if (data[i] < 250) {
                        return true;
                    }
                }
            } catch (e) {
                return false;
            }
            return false;
        }

        function encodeCanvasBlob(decoded, maxDim, mimeType, quality) {
            return new Promise(function (resolve) {
                var longest = Math.max(decoded.width, decoded.height, 1);
                var ratio = Math.min(1, maxDim / longest);
                var targetW = Math.max(1, Math.round(decoded.width * ratio));
                var targetH = Math.max(1, Math.round(decoded.height * ratio));

                var canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                var ctx = canvas.getContext('2d');
                if (!ctx) {
                    resolve(null);
                    return;
                }

                if (mimeType === 'image/jpeg') {
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, targetW, targetH);
                } else {
                    ctx.clearRect(0, 0, targetW, targetH);
                }

                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(decoded.source, 0, 0, targetW, targetH);

                if (typeof canvas.toBlob !== 'function') {
                    resolve(null);
                    return;
                }

                canvas.toBlob(function (blob) {
                    resolve(blob || null);
                }, mimeType, quality);
            });
        }

        function compressPhotoIfNeeded(file, ext) {
            // Foto kecil (<= 1,2 MB) tidak perlu dikompres ulang
            if (file.size <= TARGET_COMPRESSED_BYTES) {
                return Promise.resolve(file);
            }

            return decodeImageSource(file).then(function (decoded) {
                var isAlphaCandidate = (ext === 'png' || ext === 'webp');
                var hasAlpha = isAlphaCandidate ? detectTransparency(decoded) : false;

                // Pilih urutan format target yang valid di backend & mempertahankan transparansi
                var targetMimes = hasAlpha
                    ? ['image/webp', 'image/png']
                    : (ext === 'png' || ext === 'webp' ? ['image/webp', 'image/jpeg'] : ['image/jpeg', 'image/webp']);

                var dimensionSteps = [1920, 1600, 1280];
                var qualitySteps = [0.86, 0.78, 0.70, 0.62];

                var bestBlob = null;
                var chain = Promise.resolve();

                targetMimes.forEach(function (mime) {
                    dimensionSteps.forEach(function (maxDim) {
                        var qualities = (mime === 'image/png') ? [undefined] : qualitySteps;
                        qualities.forEach(function (q) {
                            chain = chain.then(function () {
                                if (bestBlob && bestBlob.size <= TARGET_COMPRESSED_BYTES) {
                                    return;
                                }
                                return encodeCanvasBlob(decoded, maxDim, mime, q).then(function (blob) {
                                    if (!blob || blob.size <= 0) return;
                                    if (ALLOWED_MIMES.indexOf(blob.type) === -1) return;
                                    if (blob.size >= file.size) return;
                                    if (!bestBlob || blob.size < bestBlob.size) {
                                        bestBlob = blob;
                                    }
                                });
                            });
                        });
                    });
                });

                return chain.then(function () {
                    decoded.cleanup();
                    if (!bestBlob || bestBlob.size >= file.size) {
                        return file;
                    }
                    var outExt = extensionForMime(bestBlob.type);
                    var outName = replaceFileExtension(file.name, outExt);
                    return new File([bestBlob], outName, {
                        type: bestBlob.type,
                        lastModified: file.lastModified || Date.now(),
                    });
                }).catch(function (err) {
                    decoded.cleanup();
                    throw err;
                });
            });
        }

        window.openCustomerServiceModal = function () {
            selectedPhotos.forEach(function (entry) {
                if (!entry.objectUrl && entry.file) {
                    entry.objectUrl = URL.createObjectURL(entry.file);
                }
            });
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            updateCharCounter(false);
            renderPhotoPreviews();
            window.setTimeout(function () {
                if (descInput) {
                    descInput.focus();
                }
            }, 0);
        };

        window.closeCustomerServiceModal = function () {
            if (isSubmitting) return;
            closePhotoLightbox();
            selectedPhotos.forEach(function (entry) {
                if (entry.objectUrl) {
                    URL.revokeObjectURL(entry.objectUrl);
                    entry.objectUrl = null;
                }
            });
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            var triggerBtn = document.getElementById('csFloatingTriggerBtn');
            if (triggerBtn) {
                triggerBtn.focus();
            }
        };

        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                window.closeCustomerServiceModal();
            }
        });

        closeBtn.addEventListener('click', window.closeCustomerServiceModal);
        cancelBtn.addEventListener('click', window.closeCustomerServiceModal);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (photoLightbox && photoLightbox.classList.contains('is-open')) {
                    closePhotoLightbox();
                    return;
                }
                if (modal.classList.contains('is-open')) {
                    window.closeCustomerServiceModal();
                }
            }
        });

        addPhotoBtn.addEventListener('click', function () {
            if (selectedPhotos.length >= MAX_PHOTOS || isSubmitting || isCompressing) return;
            photoInput.value = '';
            photoInput.click();
        });

        photoInput.addEventListener('change', function () {
            if (isCompressing || isSubmitting) {
                photoInput.value = '';
                return;
            }

            setError(photoError, '');
            var files = photoInput.files;
            if (!files || files.length === 0) return;

            var file = files[0];
            photoInput.value = '';

            if (selectedPhotos.length >= MAX_PHOTOS) {
                setError(photoError, 'Maksimal ' + MAX_PHOTOS + ' foto dalam satu laporan.');
                return;
            }

            var ext = (file.name || '').split('.').pop().toLowerCase();
            var mime = String(file.type || '').toLowerCase();

            if (ALLOWED_EXTS.indexOf(ext) === -1 || (mime !== '' && ALLOWED_MIMES.indexOf(mime) === -1)) {
                setError(photoError, 'Format foto tidak didukung. Hanya diperbolehkan PNG, JPG, JPEG, atau WEBP.');
                return;
            }

            if (file.size <= 0 || file.size > MAX_PHOTO_BYTES) {
                setError(photoError, 'Ukuran setiap foto maksimal 5 MB.');
                return;
            }

            setCompressingState(true);

            compressPhotoIfNeeded(file, ext)
                .then(function (readyFile) {
                    setCompressingState(false);

                    if (!readyFile || readyFile.size <= 0 || readyFile.size > MAX_PHOTO_BYTES) {
                        setError(photoError, 'Ukuran foto melebihi batas maksimal 5 MB.');
                        return;
                    }

                    if (readyFile.size > MAX_ACCEPTABLE_COMPRESSED_BYTES) {
                        setError(photoError, 'Ukuran foto masih terlalu besar setelah kompresi agar teks tetap terbaca. Silakan gunakan foto yang lebih kecil atau potong area yang diperlukan.');
                        return;
                    }

                    if (getCurrentTotalPhotoBytes() + readyFile.size > MAX_TOTAL_BYTES) {
                        setError(photoError, 'Total ukuran seluruh foto melebihi batas optimal (6 MB). Hapus salah satu foto atau gunakan foto berukuran lebih kecil.');
                        return;
                    }

                    selectedPhotos.push({
                        file: readyFile,
                        objectUrl: URL.createObjectURL(readyFile),
                    });

                    renderPhotoPreviews();
                })
                .catch(function () {
                    setCompressingState(false);
                    setError(photoError, 'Foto tidak dapat dibaca atau dikompres oleh browser. Pastikan berkas gambar tidak rusak.');
                });
        });

        descInput.addEventListener('input', function () {
            updateCharCounter(true);
        });
        descInput.addEventListener('paste', function () {
            window.setTimeout(function () {
                updateCharCounter(true);
            }, 0);
        });
        descInput.addEventListener('change', function () {
            updateCharCounter(true);
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (isSubmitting || isCompressing) return;

            setError(photoError, '');
            var chars = updateCharCounter(false);
            if (descInput.value.trim() === '' || chars <= 0) {
                setError(descError, 'Silakan tulis deskripsi masalah atau saran terlebih dahulu.');
                descInput.focus();
                return;
            }
            if (chars > MAX_CHARS) {
                descInput.focus();
                return;
            }

            var formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('description', descInput.value.replace(/\r\n?/g, '\n'));
            formData.append('page_url', window.location.pathname || '');
            selectedPhotos.forEach(function (entry) {
                formData.append('photos[]', entry.file);
            });

            setSubmittingState(true);

            fetch('{{ route('feedback-reports.store') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, status: res.status, data: data };
                    }).catch(function () {
                        return { ok: res.ok, status: res.status, data: {} };
                    });
                })
                .then(function (result) {
                    setSubmittingState(false);

                    if (result.ok) {
                        resetFormState();
                        window.closeCustomerServiceModal();
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Laporan Terkirim',
                                text: (result.data && result.data.message) ? result.data.message : 'Terima kasih! Laporan & saran Anda berhasil dikirim.',
                                confirmButtonText: 'Oke',
                                confirmButtonColor: '#006A71',
                            });
                        }
                        return;
                    }

                    var errMsg = 'Gagal mengirim laporan. Silakan periksa kembali input Anda.';
                    if (result.status === 413) {
                        errMsg = 'Total ukuran foto yang dikirim melebihi batas kapasitas server. Kurangi ukuran atau jumlah foto lalu coba lagi.';
                        setError(photoError, errMsg);
                    } else if (result.status === 429) {
                        errMsg = 'Terlalu banyak pengiriman dalam waktu singkat. Silakan coba beberapa saat lagi.';
                    } else if (result.data && result.data.errors) {
                        var firstKey = Object.keys(result.data.errors)[0];
                        if (firstKey && result.data.errors[firstKey] && result.data.errors[firstKey][0]) {
                            errMsg = result.data.errors[firstKey][0];
                            if (firstKey.indexOf('photo') === 0) {
                                setError(photoError, errMsg);
                            } else if (firstKey === 'description') {
                                setError(descError, errMsg);
                            }
                        }
                    } else if (result.data && result.data.message) {
                        errMsg = result.data.message;
                    }

                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Mengirim',
                            text: errMsg,
                            confirmButtonText: 'Tutup',
                            confirmButtonColor: '#006A71',
                        });
                    }
                })
                .catch(function () {
                    setSubmittingState(false);
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gangguan Koneksi',
                            text: 'Tidak dapat menghubungi server. Input Anda tetap dipertahankan, silakan coba lagi.',
                            confirmButtonText: 'Tutup',
                            confirmButtonColor: '#006A71',
                        });
                    }
                });
        });
    })();
</script>
