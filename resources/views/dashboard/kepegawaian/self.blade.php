<x-header></x-header>

@php
    $hasBukti = $kepegawaian && $kepegawaian->hasBukti();
    $hasFoto = $kepegawaian && $kepegawaian->hasFoto();
    $fotoUrl = $hasFoto ? route('kepegawaian.foto.show', ['dosen' => $dosen->id, 'v' => $kepegawaian->updated_at?->timestamp ?? 1]) : null;
    $hasSavedData = $kepegawaian !== null;
    $missingFields = $kepegawaian ? $kepegawaian->missingFields($dosen) : ['Semua data kepegawaian'];
    $isComplete = $kepegawaian && empty($missingFields);
    $openFormByDefault = $errors->any();
@endphp

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Data Kepegawaian" description="Lihat dan kelola data kepegawaian pribadi Anda" />

        @if (session('success'))
            <div
                style="margin-top: 20px; padding: 14px 18px; border-radius: 12px; background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500;">
                <svg style="width: 20px; height: 20px; flex-shrink: 0; color: #059669;" fill="none" stroke="currentColor"
                    stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                style="margin-top: 20px; padding: 14px 18px; border-radius: 12px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500;">
                <svg style="width: 20px; height: 20px; flex-shrink: 0; color: #dc2626;" fill="none" stroke="currentColor"
                    stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (!$dosen)
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">
                <p style="font-size: 14px; color: #b91c1c; font-weight: 600;">
                    Profil dosen Anda belum terhubung. Silakan hubungi Admin untuk melengkapi akun dosen Anda.
                </p>
            </div>
        @else
            <!-- Kartu Tabel Ringkasan Data Kepegawaian Pribadi (1 Baris) -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">
                <div
                    style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 20px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <h2 style="font-size: 18px; font-weight: 700; color: #1e293b; margin: 0;">
                                Data Kepegawaian Saya
                            </h2>
                            @if ($isComplete)
                                <span
                                    style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0;">
                                    Lengkap
                                </span>
                            @else
                                <span
                                    style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                    Tidak Lengkap
                                </span>
                            @endif
                        </div>
                        @if (!$isComplete && !empty($missingFields))
                            <p style="font-size: 12px; color: #b45309; margin-top: 5px; margin-bottom: 0;">
                                Belum diisi: {{ implode(', ', $missingFields) }}
                            </p>
                        @endif

                    </div>

                    <button type="button" id="btnToggleFormKepegawaian"
                        aria-expanded="{{ $openFormByDefault ? 'true' : 'false' }}"
                        aria-controls="panelFormKepegawaian"
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; background-color: #48A6A7; color: #ffffff; font-size: 14px; font-weight: 600; border: none; cursor: pointer; transition: background-color 0.2s;"
                        onmouseover="this.style.backgroundColor='#006A71'"
                        onmouseout="this.style.backgroundColor='#48A6A7'">
                        <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span
                            id="btnToggleFormLabel">{{ $hasSavedData ? 'Ubah Data Kepegawaian' : 'Lengkapi Data Kepegawaian' }}</span>
                    </button>
                </div>

                <!-- Ringkasan Data Kepegawaian (Layout Kartu KTP: Pas Foto 3x4 di Kiri + Rincian Urut ke Bawah di Kanan) -->
                <div style="display: flex; flex-wrap: wrap; gap: 28px; align-items: flex-start; padding: 22px 24px; border-radius: 14px; background: linear-gradient(135deg, #f8fcfc 0%, #f1f7f8 100%); border: 1px solid #cbd5e1;">
                    <!-- Pas Foto 3x4 di Kiri -->
                    <div style="flex: 0 0 128px; display: flex; flex-direction: column; align-items: center; gap: 8px;">
                        <div style="width: 120px; height: 160px; border-radius: 10px; border: 2px solid #9ACBD0; background-color: #ffffff; overflow: hidden; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);">
                            @if ($hasFoto && $fotoUrl)
                                <img src="{{ $fotoUrl }}" alt="Pas Foto Kepegawaian {{ $dosen->nama_lengkap }}"
                                    style="width: 100%; height: 100%; object-fit: cover;" />
                            @else
                                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 10px; text-align: center; color: #94a3b8;">
                                    <svg style="width: 38px; height: 38px; color: #cbd5e1;" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span style="font-size: 11px; font-weight: 600; color: #94a3b8; line-height: 1.25;">Belum ada foto 3&times;4</span>
                                </div>
                            @endif
                        </div>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">Pas Foto 3&times;4</span>
                    </div>

                    <!-- Rincian Data Urut Vertikal ke Bawah (Format KTP) -->
                    <div style="flex: 1 1 360px; min-width: 0; background-color: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 14px 18px;">
                        <dl style="margin: 0; display: flex; flex-direction: column;">
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">Nama Dosen</dt>
                                <dd style="margin: 0; font-size: 14.5px; font-weight: 700; color: #0f172a;">{{ $dosen->nama_lengkap ?: '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">Tempat, Tgl Lahir</dt>
                                <dd style="margin: 0; font-size: 13.5px; color: #1e293b;">{{ $kepegawaian ? $kepegawaian->formattedTempatTanggalLahir() : '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">Alamat Rumah</dt>
                                <dd style="margin: 0; font-size: 13.5px; color: #1e293b; white-space: pre-line;">{{ $kepegawaian?->alamat_rumah ?: '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">NIK (KTP)</dt>
                                <dd style="margin: 0; font-size: 13.5px; font-family: monospace; color: #1e293b;">{{ $kepegawaian?->nik ?: '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">No Handphone</dt>
                                <dd style="margin: 0; font-size: 13.5px; color: #1e293b;">{{ $dosen->no_telepon ?: '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">Nomor Serdos</dt>
                                <dd style="margin: 0; font-size: 13.5px; color: #1e293b;">{{ $kepegawaian?->nomor_serdos ?: '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">JFA &mdash; Jabatan</dt>
                                <dd style="margin: 0; font-size: 13.5px; color: #1e293b;">{{ $kepegawaian?->jfa_jabatan ?: '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; align-items: baseline;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">JFA &mdash; TMT</dt>
                                <dd style="margin: 0; font-size: 13.5px; color: #1e293b;">{{ $kepegawaian ? $kepegawaian->formattedTmt() : '-' }}</dd>
                            </div>
                            <div style="display: grid; grid-template-columns: minmax(140px, 195px) 1fr; gap: 10px; padding: 9px 0 2px 0; align-items: center;">
                                <dt style="font-size: 12.5px; font-weight: 600; color: #64748b;">Bukti Dokumen</dt>
                                <dd style="margin: 0;">
                                    @if ($hasBukti)
                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                                            <a href="{{ route('kepegawaian.bukti.download', $dosen->id) }}"
                                                style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 8px; background-color: #e0f4f5; color: #006A71; font-size: 12.5px; font-weight: 600; text-decoration: none; border: 1px solid #9ACBD0; word-break: break-all;">
                                                <svg style="width: 15px; height: 15px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                <span>{{ $kepegawaian->bukti_nama_asli }}</span>
                                            </a>
                                            @if (strtolower((string) $kepegawaian->bukti_mime) === 'application/pdf')
                                                <a href="{{ route('kepegawaian.bukti.download', ['dosen' => $dosen->id, 'inline' => 1]) }}"
                                                    target="_blank" rel="noopener noreferrer"
                                                    style="font-size: 12px; color: #457B9D; font-weight: 600; text-decoration: underline;">
                                                    Lihat PDF
                                                </a>
                                            @endif
                                            @if (!empty($kepegawaian->keterangan))
                                                <span style="font-size: 12.5px; color: #475569;">&mdash; {{ $kepegawaian->keterangan }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span style="font-size: 12.5px; color: #dc2626; font-weight: 500;">Belum ada file bukti</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                @if ($kepegawaian?->updated_at)
                    <p style="margin-top: 10px; font-size: 12px; color: #64748b;">
                        Terakhir diperbarui: {{ $kepegawaian->updated_at->format('d-m-Y H:i') }}
                    </p>
                @endif
            </div>

            <!-- Popup Modal Isi / Edit Data Kepegawaian Pribadi -->
            <div id="panelFormKepegawaian" role="dialog" aria-modal="true" aria-labelledby="modalFormKepegawaianTitle"
                style="{{ $openFormByDefault ? 'display: flex;' : 'display: none;' }} position: fixed; inset: 0; z-index: 60; background-color: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 16px; overflow-y: auto;">
                <div style="background-color: #ffffff; border-radius: 16px; width: 100%; max-width: 740px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; padding: 16px 22px; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; background-color: #ffffff; z-index: 5;">
                        <div>
                            <h3 id="modalFormKepegawaianTitle" style="font-size: 17px; font-weight: 700; color: #006A71; margin: 0;">
                                {{ $hasSavedData ? 'Ubah Data Kepegawaian' : 'Lengkapi Data Kepegawaian' }}
                            </h3>
                            <p style="font-size: 12.5px; color: #64748b; margin: 3px 0 0 0;">
                                Hanya <strong>Bukti Dokumen</strong> (<span style="color: #dc2626; font-weight: 700;">*</span>) yang wajib diunggah. Kolom lain bersifat opsional.
                            </p>
                        </div>
                        <button type="button" id="btnCloseModalSelf" aria-label="Tutup"
                            style="width: 34px; height: 34px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #f8fafc; color: #475569; font-size: 18px; cursor: pointer; flex-shrink: 0;">
                            &times;
                        </button>
                    </div>

                <form id="formKepegawaianSelf" action="{{ route('kepegawaian.self.update') }}" method="POST"
                    enctype="multipart/form-data" style="padding: 18px 22px;" novalidate>
                    @csrf

                    <!-- Pas Foto Khusus Data Kepegawaian (3x4, Opsional, terpisah dari Foto Profil) -->
                    <div style="margin-bottom: 18px; padding: 14px 16px; border-radius: 12px; background-color: #f8fafc; border: 1px solid {{ $errors->has('foto_kepegawaian') ? '#fca5a5' : '#cbd5e1' }}; display: flex; flex-wrap: wrap; align-items: center; gap: 16px;">
                        <div style="width: 72px; height: 96px; border-radius: 8px; border: 2px solid #9ACBD0; background-color: #ffffff; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <img id="fotoPreviewSelf" src="{{ $fotoUrl ?? '' }}" alt="Pratinjau Pas Foto"
                                style="width: 100%; height: 100%; object-fit: cover; {{ $hasFoto ? 'display: block;' : 'display: none;' }}" />
                            <svg id="fotoPlaceholderSelf" style="width: 28px; height: 28px; color: #cbd5e1; {{ $hasFoto ? 'display: none;' : 'display: block;' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div style="flex: 1 1 240px; min-width: 0;">
                            <label for="foto_kepegawaian" style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 4px;">
                                Pas Foto Data Kepegawaian (3&times;4) <span style="font-weight: 500; color: #64748b;">(Opsional)</span>
                            </label>
                            <p style="font-size: 12px; color: #64748b; margin: 0 0 10px 0;">
                                Khusus untuk Data Kepegawaian &amp; ekspor Excel (terpisah dari foto profil akun). Format JPG, PNG, atau WEBP, maks. 2 MB.
                            </p>
                            <input type="file" id="foto_kepegawaian" name="foto_kepegawaian" class="sr-only"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                                <label for="foto_kepegawaian"
                                    style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; background-color: #ffffff; color: #006A71; border: 1px solid #006A71; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                                    <span>{{ $hasFoto ? 'Ganti Pas Foto' : 'Pilih Pas Foto' }}</span>
                                </label>
                                <span id="fotoFileNameSelf" style="font-size: 12px; color: #475569;">{{ $hasFoto ? $kepegawaian->foto_nama_asli : 'Belum ada foto dipilih' }}</span>
                            </div>
                            <p id="err_foto_kepegawaian"
                                style="font-size: 12px; color: #dc2626; margin: 6px 0 0 0; {{ $errors->has('foto_kepegawaian') ? '' : 'display: none;' }}">
                                {{ $errors->first('foto_kepegawaian') }}
                            </p>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                        <!-- Nama Dosen (otomatis dari profil) -->
                        <div>
                            <label
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                Nama Dosen
                            </label>
                            <input type="text" value="{{ $dosen->nama_lengkap }}" readonly
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #f1f5f9; color: #475569; font-size: 14px; cursor: not-allowed;">
                            <p style="font-size: 11px; color: #64748b; margin-top: 4px;">Diambil otomatis dari data profil
                                dosen Anda.</p>
                        </div>

                        <!-- No Handphone -->
                        <div>
                            <label for="no_telepon"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                No Handphone
                            </label>
                            <input type="text" id="no_telepon" name="no_telepon"
                                value="{{ old('no_telepon', $dosen->no_telepon) }}" placeholder="Contoh: 081234567890"
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('no_telepon') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; background-color: #ffffff;">
                            <p id="err_no_telepon"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('no_telepon') ? '' : 'display: none;' }}">
                                {{ $errors->first('no_telepon') }}
                            </p>
                        </div>

                        <!-- Tempat Lahir -->
                        <div>
                            <label for="tempat_lahir"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                Tempat Lahir
                            </label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir"
                                value="{{ old('tempat_lahir', $kepegawaian?->tempat_lahir) }}" placeholder="Contoh: Jakarta"
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('tempat_lahir') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; background-color: #ffffff;">
                            <p id="err_tempat_lahir"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('tempat_lahir') ? '' : 'display: none;' }}">
                                {{ $errors->first('tempat_lahir') }}
                            </p>
                        </div>

                        <!-- Tanggal Lahir (Kalender Kotak) -->
                        @php
                            $oldTglLahir = old('tanggal_lahir', $kepegawaian?->tanggal_lahir?->format('Y-m-d'));
                        @endphp
                        <div>
                            <label for="btn_tanggal_lahir"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                Tanggal Lahir
                            </label>
                            <input type="hidden" id="tanggal_lahir" name="tanggal_lahir" value="{{ $oldTglLahir ?? '' }}">
                            <button type="button" id="btn_tanggal_lahir"
                                class="kp-dp-trigger {{ $errors->has('tanggal_lahir') ? 'is-error' : '' }}"
                                data-dp-target="tanggal_lahir"
                                data-dp-placeholder="Pilih Tanggal Lahir"
                                data-dp-min-year="1940"
                                data-dp-max-year="{{ date('Y') }}"
                                data-dp-max-date="{{ date('Y-m-d') }}"
                                aria-expanded="false"
                                aria-haspopup="dialog">
                                <span class="kp-dp-trigger-left">
                                    <svg style="width: 17px; height: 17px; color: #006A71; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span class="kp-dp-trigger-text is-placeholder" data-dp-display>Pilih Tanggal Lahir</span>
                                </span>
                                <span class="kp-dp-trigger-actions">
                                    <span class="kp-dp-clear-btn" data-dp-inline-clear title="Hapus tanggal" aria-label="Hapus tanggal lahir">&times;</span>
                                    <svg class="kp-dp-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </button>
                            <p id="err_tanggal_lahir"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('tanggal_lahir') ? '' : 'display: none;' }}">
                                {{ $errors->first('tanggal_lahir') }}
                            </p>
                        </div>

                        <!-- NIK (KTP) -->
                        <div>
                            <label for="nik"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                NIK (KTP)
                            </label>
                            <input type="text" id="nik" name="nik" maxlength="16" inputmode="numeric"
                                value="{{ old('nik', $kepegawaian?->nik) }}" placeholder="16 digit angka NIK"
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('nik') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; font-family: monospace; background-color: #ffffff;">
                            <p id="err_nik"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('nik') ? '' : 'display: none;' }}">
                                {{ $errors->first('nik') }}
                            </p>
                        </div>

                        <!-- Nomor Serdos -->
                        <div>
                            <label for="nomor_serdos"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                Nomor Serdos
                            </label>
                            <input type="text" id="nomor_serdos" name="nomor_serdos"
                                value="{{ old('nomor_serdos', $kepegawaian?->nomor_serdos) }}"
                                placeholder="Nomor Serdos (jika ada)"
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('nomor_serdos') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; background-color: #ffffff;">
                            <p id="err_nomor_serdos"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('nomor_serdos') ? '' : 'display: none;' }}">
                                {{ $errors->first('nomor_serdos') }}
                            </p>
                        </div>

                        <!-- JFA - Jabatan (Isi manual, bukan dropdown) -->
                        <div>
                            <label for="jfa_jabatan"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                Jabatan Fungsional Akademik (JFA) - Jabatan
                            </label>
                            <input type="text" id="jfa_jabatan" name="jfa_jabatan"
                                value="{{ old('jfa_jabatan', $kepegawaian?->jfa_jabatan) }}"
                                placeholder="Contoh: Asisten Ahli / Lektor"
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('jfa_jabatan') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; background-color: #ffffff;">
                            <p id="err_jfa_jabatan"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('jfa_jabatan') ? '' : 'display: none;' }}">
                                {{ $errors->first('jfa_jabatan') }}
                            </p>
                        </div>

                        <!-- JFA - TMT (Kalender Kotak) -->
                        @php
                            $oldTmt = old('jfa_tmt', $kepegawaian?->jfa_tmt?->format('Y-m-d'));
                        @endphp
                        <div>
                            <label for="btn_jfa_tmt"
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                JFA - TMT (Terhitung Mulai Tanggal)
                            </label>
                            <input type="hidden" id="jfa_tmt" name="jfa_tmt" value="{{ $oldTmt ?? '' }}">
                            <button type="button" id="btn_jfa_tmt"
                                class="kp-dp-trigger {{ $errors->has('jfa_tmt') ? 'is-error' : '' }}"
                                data-dp-target="jfa_tmt"
                                data-dp-placeholder="Pilih Tanggal TMT"
                                data-dp-min-year="1960"
                                data-dp-max-year="{{ date('Y') }}"
                                data-dp-max-date="{{ date('Y-m-d') }}"
                                aria-expanded="false"
                                aria-haspopup="dialog">
                                <span class="kp-dp-trigger-left">
                                    <svg style="width: 17px; height: 17px; color: #006A71; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span class="kp-dp-trigger-text is-placeholder" data-dp-display>Pilih Tanggal TMT</span>
                                </span>
                                <span class="kp-dp-trigger-actions">
                                    <span class="kp-dp-clear-btn" data-dp-inline-clear title="Hapus tanggal" aria-label="Hapus tanggal TMT">&times;</span>
                                    <svg class="kp-dp-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </button>
                            <p id="err_jfa_tmt"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('jfa_tmt') ? '' : 'display: none;' }}">
                                {{ $errors->first('jfa_tmt') }}
                            </p>
                        </div>
                    </div>

                    <!-- Alamat Rumah Saat ini -->
                    <div style="margin-top: 18px;">
                        <label for="alamat_rumah"
                            style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Alamat Rumah Saat ini
                        </label>
                        <textarea id="alamat_rumah" name="alamat_rumah" rows="3"
                            placeholder="Masukkan alamat domisili lengkap saat ini"
                            style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('alamat_rumah') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; background-color: #ffffff;">{{ old('alamat_rumah', $kepegawaian?->alamat_rumah) }}</textarea>
                        <p id="err_alamat_rumah"
                            style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('alamat_rumah') ? '' : 'display: none;' }}">
                            {{ $errors->first('alamat_rumah') }}
                        </p>
                    </div>

                    <!-- Keterangan: Upload Bukti Wajib (PDF, Word, Excel) -->
                    <div style="margin-top: 18px; padding: 16px; border-radius: 12px; background-color: #f8fafc; border: 1px solid {{ $errors->has('bukti') ? '#fca5a5' : '#cbd5e1' }};"
                        id="buktiContainerSelf">
                        <label for="bukti"
                            style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                            Keterangan — Upload Bukti Dokumen <span style="color: #dc2626;">* (Wajib)</span>
                        </label>
                        <p style="font-size: 12px; color: #64748b; margin-bottom: 12px;">
                            Unggah dokumen pendukung kepegawaian dalam format <strong>PDF (.pdf)</strong>, <strong>Word
                                (.doc, .docx)</strong>, atau <strong>Excel (.xls, .xlsx)</strong>, maksimal <strong>10 MB</strong>.
                        </p>

                        @if ($hasBukti)
                            <div id="savedBuktiBoxSelf"
                                style="margin-bottom: 12px; padding: 10px 14px; border-radius: 10px; background-color: #ecfdf5; border: 1px solid #a7f3d0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
                                <div style="display: flex; align-items: center; gap: 8px; min-width: 0;">
                                    <svg style="width: 18px; height: 18px; color: #059669; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span style="font-size: 12.5px; color: #065f46; font-weight: 600; word-break: break-word;">
                                        File bukti tersimpan: {{ $kepegawaian->bukti_nama_asli }}
                                        @if ($kepegawaian->formattedBuktiSize())
                                            ({{ $kepegawaian->formattedBuktiSize() }})
                                        @endif
                                    </span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                                    @if (strtolower((string) $kepegawaian->bukti_mime) === 'application/pdf')
                                        <a href="{{ route('kepegawaian.bukti.download', ['dosen' => $dosen->id, 'inline' => 1]) }}"
                                            target="_blank" rel="noopener noreferrer"
                                            style="font-size: 12px; color: #457B9D; font-weight: 600; text-decoration: underline;">
                                            Lihat PDF
                                        </a>
                                    @endif
                                    <a href="{{ route('kepegawaian.bukti.download', $dosen->id) }}"
                                        style="font-size: 12px; color: #006A71; font-weight: 600; text-decoration: underline;">
                                        Unduh File
                                    </a>
                                    <button type="button" id="btnDeleteSavedBuktiSelf"
                                        data-delete-url="{{ route('kepegawaian.bukti.delete', $dosen->id) }}"
                                        style="padding: 4px 10px; border-radius: 6px; border: 1px solid #fca5a5; background-color: #fef2f2; color: #b91c1c; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endif

                        <!-- Custom Accessible File Dropzone (hanya tampil jika belum ada file bukti tersimpan) -->
                        <div id="buktiDropzoneSelf"
                            style="position: relative; border: 2px dashed {{ $errors->has('bukti') ? '#dc2626' : '#9ACBD0' }}; border-radius: 12px; background-color: #ffffff; padding: 20px 16px; text-align: center; transition: border-color 0.2s ease, background-color 0.2s ease; cursor: pointer; {{ $hasBukti ? 'display: none;' : '' }}">
                            <input type="file" id="bukti" name="bukti"
                                class="sr-only"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                data-has-existing="{{ $hasBukti ? '1' : '0' }}"
                                aria-describedby="buktiHintSelf err_bukti_text">

                            <div id="buktiPlaceholderSelf" style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                <div style="width: 44px; height: 44px; border-radius: 12px; background-color: #E0F4F5; color: #006A71; display: inline-flex; align-items: center; justify-content: center;">
                                    <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                </div>
                                <div style="font-size: 13.5px; color: #1e293b; font-weight: 600;">
                                    {{ $hasBukti ? 'Unggah dokumen baru untuk mengganti bukti' : 'Seret file ke sini atau klik untuk memilih dokumen' }}
                                </div>
                                <p id="buktiHintSelf" style="font-size: 12px; color: #64748b; margin: 0;">
                                    Format: PDF, DOC, DOCX, XLS, XLSX &bull; Maksimal 10 MB
                                </p>
                                <label for="bukti"
                                    style="margin-top: 4px; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; background-color: #006A71; color: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;">
                                    <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <span>{{ $hasBukti ? 'Pilih Dokumen Pengganti' : 'Pilih Dokumen' }}</span>
                                </label>
                            </div>

                            <!-- Preview File Terpilih -->
                            <div id="buktiSelectedPreviewSelf"
                                style="display: none; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; text-align: left; padding: 10px 12px; border-radius: 10px; background-color: #f0f9fa; border: 1px solid #9ACBD0;">
                                <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                                    <div style="width: 36px; height: 36px; border-radius: 9px; background-color: #006A71; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div style="min-width: 0;">
                                        <p id="buktiSelectedNameSelf" style="font-size: 13px; font-weight: 700; color: #0f172a; margin: 0; word-break: break-all;"></p>
                                        <p id="buktiSelectedSizeSelf" style="font-size: 11.5px; color: #475569; margin: 2px 0 0 0;"></p>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                                    <label for="bukti"
                                        style="padding: 6px 12px; border-radius: 7px; border: 1px solid #006A71; background-color: #ffffff; color: #006A71; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        Ganti File
                                    </label>
                                    <button type="button" id="btnClearBuktiSelf"
                                        style="padding: 6px 10px; border-radius: 7px; border: 1px solid #fca5a5; background-color: #fef2f2; color: #b91c1c; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Alert kecil wajib upload di bawah field -->
                        <div id="err_bukti" role="alert"
                            style="margin-top: 8px; padding: 8px 12px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px; font-weight: 600; align-items: center; gap: 6px; {{ $errors->has('bukti') ? 'display: flex;' : 'display: none;' }}">
                            <svg style="width: 16px; height: 16px; flex-shrink: 0;" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                            <span id="err_bukti_text">{{ $errors->first('bukti') }}</span>
                        </div>

                        <div style="margin-top: 12px;">
                            <label for="keterangan"
                                style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">
                                Catatan Keterangan Tambahan (Opsional)
                            </label>
                            <input type="text" id="keterangan" name="keterangan"
                                value="{{ old('keterangan', $kepegawaian?->keterangan) }}"
                                placeholder="Catatan singkat mengenai dokumen bukti (opsional)"
                                style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #ffffff; font-size: 13px;">
                        </div>
                    </div>

                    <div style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" id="btnBatalFormSelf"
                            style="padding: 9px 18px; border-radius: 9px; border: 1px solid #cbd5e1; background-color: #ffffff; color: #475569; font-size: 14px; font-weight: 600; cursor: pointer;">
                            Batal
                        </button>
                        <button type="submit" id="btnSimpanKepegawaianSelf"
                            style="padding: 9px 20px; border-radius: 9px; border: none; background-color: #006A71; color: #ffffff; font-size: 14px; font-weight: 600; cursor: pointer;">
                            Simpan Data Kepegawaian
                        </button>
                    </div>
                </form>
                </div>
            </div>
        @endif
    </main>

    <x-kepegawaian-datepicker-assets />

    <script>
        (function () {
            const initialTglLahir = @json($kepegawaian?->tanggal_lahir?->format('Y-m-d') ?? '');
            const initialTmt = @json($kepegawaian?->jfa_tmt?->format('Y-m-d') ?? '');
            const initialFotoUrl = @json($fotoUrl ?? '');
            const initialFotoName = @json($hasFoto ? ($kepegawaian->foto_nama_asli ?? '') : 'Belum ada foto dipilih');
            const allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

            const fotoInputSelf = document.getElementById('foto_kepegawaian');
            const fotoPreviewSelf = document.getElementById('fotoPreviewSelf');
            const fotoPlaceholderSelf = document.getElementById('fotoPlaceholderSelf');
            const fotoFileNameSelf = document.getElementById('fotoFileNameSelf');
            const errFotoSelf = document.getElementById('err_foto_kepegawaian');

            function resetFotoPreviewSelf() {
                if (!fotoPreviewSelf || !fotoPlaceholderSelf) return;
                if (initialFotoUrl) {
                    fotoPreviewSelf.src = initialFotoUrl;
                    fotoPreviewSelf.style.display = 'block';
                    fotoPlaceholderSelf.style.display = 'none';
                } else {
                    fotoPreviewSelf.src = '';
                    fotoPreviewSelf.style.display = 'none';
                    fotoPlaceholderSelf.style.display = 'block';
                }
                if (fotoFileNameSelf) fotoFileNameSelf.textContent = initialFotoName;
                if (errFotoSelf) { errFotoSelf.textContent = ''; errFotoSelf.style.display = 'none'; }
            }

            if (fotoInputSelf) {
                fotoInputSelf.addEventListener('change', function () {
                    const file = fotoInputSelf.files && fotoInputSelf.files[0];
                    if (!file) {
                        resetFotoPreviewSelf();
                        return;
                    }
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
                        if (errFotoSelf) {
                            errFotoSelf.textContent = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
                            errFotoSelf.style.display = 'block';
                        }
                        fotoInputSelf.value = '';
                        return;
                    }
                    if (file.size > 2 * 1024 * 1024) {
                        if (errFotoSelf) {
                            errFotoSelf.textContent = 'Ukuran foto maksimal 2 MB.';
                            errFotoSelf.style.display = 'block';
                        }
                        fotoInputSelf.value = '';
                        return;
                    }
                    if (errFotoSelf) { errFotoSelf.textContent = ''; errFotoSelf.style.display = 'none'; }
                    if (fotoFileNameSelf) fotoFileNameSelf.textContent = file.name;
                    if (fotoPreviewSelf && fotoPlaceholderSelf) {
                        fotoPreviewSelf.src = URL.createObjectURL(file);
                        fotoPreviewSelf.style.display = 'block';
                        fotoPlaceholderSelf.style.display = 'none';
                    }
                });
            }
            const maxBytes = 10 * 1024 * 1024;

            const toggleBtn = document.getElementById('btnToggleFormKepegawaian');
            const cancelBtn = document.getElementById('btnBatalFormSelf');
            const panel = document.getElementById('panelFormKepegawaian');
            const form = document.getElementById('formKepegawaianSelf');
            const buktiInput = document.getElementById('bukti');
            const buktiBox = document.getElementById('buktiContainerSelf');
            const buktiDropzone = document.getElementById('buktiDropzoneSelf');
            const buktiPlaceholder = document.getElementById('buktiPlaceholderSelf');
            const buktiSelectedPreview = document.getElementById('buktiSelectedPreviewSelf');
            const buktiSelectedName = document.getElementById('buktiSelectedNameSelf');
            const buktiSelectedSize = document.getElementById('buktiSelectedSizeSelf');
            const btnClearBukti = document.getElementById('btnClearBuktiSelf');
            const errBukti = document.getElementById('err_bukti');
            const errBuktiText = document.getElementById('err_bukti_text');

            function formatBytes(bytes) {
                if (!bytes || bytes <= 0) return '0 KB';
                if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
                return (bytes / 1024).toFixed(1) + ' KB';
            }

            function renderBuktiPreview() {
                if (!buktiInput || !buktiPlaceholder || !buktiSelectedPreview) return;
                const files = buktiInput.files;
                if (files && files.length > 0) {
                    const file = files[0];
                    buktiSelectedName.textContent = file.name;
                    buktiSelectedSize.textContent = formatBytes(file.size);
                    buktiPlaceholder.style.display = 'none';
                    buktiSelectedPreview.style.display = 'flex';
                } else {
                    buktiSelectedName.textContent = '';
                    buktiSelectedSize.textContent = '';
                    buktiPlaceholder.style.display = 'flex';
                    buktiSelectedPreview.style.display = 'none';
                }
            }

            function openSelfModal() {
                if (!panel) return;
                panel.style.display = 'flex';
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
            }

            function closeSelfModal() {
                if (window.KepegawaianDatePicker) {
                    window.KepegawaianDatePicker.close();
                }
                if (form) {
                    form.reset();
                    if (window.KepegawaianDatePicker) {
                        window.KepegawaianDatePicker.setValue('tanggal_lahir', initialTglLahir);
                        window.KepegawaianDatePicker.setValue('jfa_tmt', initialTmt);
                    }
                    ['tempat_lahir', 'tanggal_lahir', 'alamat_rumah', 'no_telepon', 'nik', 'jfa_jabatan', 'jfa_tmt'].forEach(function (id) {
                        setFieldError(id, '');
                    });
                    setBuktiError('');
                    renderBuktiPreview();
                    resetFotoPreviewSelf();
                }
                if (panel) panel.style.display = 'none';
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
            }

            if (toggleBtn && panel) {
                toggleBtn.addEventListener('click', openSelfModal);
            }

            if (cancelBtn) {
                cancelBtn.addEventListener('click', closeSelfModal);
            }

            const closeTopBtn = document.getElementById('btnCloseModalSelf');
            if (closeTopBtn) {
                closeTopBtn.addEventListener('click', closeSelfModal);
            }

            if (panel) {
                panel.addEventListener('click', function (e) {
                    if (e.target === panel) closeSelfModal();
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && panel.style.display === 'flex') {
                        closeSelfModal();
                    }
                });
            }

            if (buktiDropzone && buktiInput) {
                buktiDropzone.addEventListener('click', function (e) {
                    if (e.target.closest('label[for="bukti"]') || e.target.closest('#btnClearBuktiSelf') || e.target === buktiInput) {
                        return;
                    }
                    buktiInput.click();
                });

                ['dragenter', 'dragover'].forEach(function (evtName) {
                    buktiDropzone.addEventListener(evtName, function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        buktiDropzone.style.borderColor = '#006A71';
                        buktiDropzone.style.backgroundColor = '#f0f9fa';
                    });
                });

                ['dragleave', 'drop'].forEach(function (evtName) {
                    buktiDropzone.addEventListener(evtName, function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        buktiDropzone.style.backgroundColor = '#ffffff';
                        if (errBukti && errBukti.style.display !== 'flex') {
                            buktiDropzone.style.borderColor = '#9ACBD0';
                        }
                    });
                });

                buktiDropzone.addEventListener('drop', function (e) {
                    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(e.dataTransfer.files[0]);
                            buktiInput.files = dt.files;
                            renderBuktiPreview();
                            validateBuktiInput();
                        } catch (err) { /* abaikan jika browser tidak mendukung DataTransfer */ }
                    }
                });
            }

            if (btnClearBukti && buktiInput) {
                btnClearBukti.addEventListener('click', function (e) {
                    e.stopPropagation();
                    buktiInput.value = '';
                    renderBuktiPreview();
                    setBuktiError('');
                });
            }

            const btnDeleteSavedBuktiSelf = document.getElementById('btnDeleteSavedBuktiSelf');
            if (btnDeleteSavedBuktiSelf) {
                btnDeleteSavedBuktiSelf.addEventListener('click', function () {
                    const deleteUrl = this.getAttribute('data-delete-url');
                    const doDelete = function () {
                        fetch(deleteUrl, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'application/json',
                            },
                        })
                        .then(async function (res) {
                            const payload = await res.json().catch(function () { return {}; });
                            if (!res.ok) throw new Error(payload.message || 'Gagal menghapus dokumen bukti.');
                            const box = document.getElementById('savedBuktiBoxSelf');
                            if (box) box.remove();
                            if (buktiDropzone) buktiDropzone.style.display = 'block';
                            if (buktiInput) buktiInput.setAttribute('data-has-existing', '0');
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: 'Berhasil',
                                    text: payload.message || 'Dokumen bukti berhasil dihapus.',
                                    icon: 'success',
                                    confirmButtonColor: '#006A71',
                                }).then(function () {
                                    window.location.reload();
                                });
                            } else {
                                window.location.reload();
                            }
                        })
                        .catch(function (err) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ title: 'Gagal', text: err.message, icon: 'error', confirmButtonColor: '#006A71' });
                            } else {
                                alert(err.message);
                            }
                        });
                    };

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Hapus Dokumen Bukti?',
                            text: 'Dokumen bukti yang tersimpan akan dihapus permanen. Anda perlu mengunggah dokumen baru sebelum menyimpan perubahan.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#DC2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, Hapus',
                            cancelButtonText: 'Batal',
                            reverseButtons: true,
                        }).then(function (r) {
                            if (r.isConfirmed) doDelete();
                        });
                    } else if (confirm('Hapus dokumen bukti yang tersimpan?')) {
                        doDelete();
                    }
                });
            }

            const tglHidden = document.getElementById('tanggal_lahir');
            const tmtHidden = document.getElementById('jfa_tmt');

            if (tglHidden) {
                tglHidden.addEventListener('change', function () {
                    setFieldError('tanggal_lahir', '');
                });
            }
            if (tmtHidden) {
                tmtHidden.addEventListener('change', function () {
                    setFieldError('jfa_tmt', '');
                });
            }

            function setFieldError(id, msg) {
                const input = document.getElementById(id);
                const errEl = document.getElementById('err_' + id);
                if (!errEl) return;
                if (id === 'tanggal_lahir' || id === 'jfa_tmt') {
                    if (window.KepegawaianDatePicker) {
                        window.KepegawaianDatePicker.setError(id, Boolean(msg));
                    }
                } else if (input) {
                    input.style.borderColor = msg ? '#dc2626' : '#94a3b8';
                }
                if (msg) {
                    errEl.textContent = msg;
                    errEl.style.display = 'block';
                } else {
                    errEl.textContent = '';
                    errEl.style.display = 'none';
                }
            }

            function setBuktiError(msg) {
                if (!errBukti || !errBuktiText || !buktiInput) return;
                if (msg) {
                    errBuktiText.textContent = msg;
                    errBukti.style.display = 'flex';
                    if (buktiDropzone) buktiDropzone.style.borderColor = '#dc2626';
                    if (buktiBox) buktiBox.style.borderColor = '#fca5a5';
                } else {
                    errBuktiText.textContent = '';
                    errBukti.style.display = 'none';
                    if (buktiDropzone) buktiDropzone.style.borderColor = '#9ACBD0';
                    if (buktiBox) buktiBox.style.borderColor = '#cbd5e1';
                }
            }

            function validateBuktiInput() {
                if (!buktiInput) return true;
                const hasExisting = buktiInput.getAttribute('data-has-existing') === '1';
                const files = buktiInput.files;

                if (!files || files.length === 0) {
                    if (!hasExisting) {
                        setBuktiError('Bukti dokumen wajib diunggah (format PDF, Word, atau Excel) sebelum menyimpan data.');
                        return false;
                    }
                    setBuktiError('');
                    return true;
                }

                const file = files[0];
                const parts = file.name.split('.');
                const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';

                if (!allowedExt.includes(ext)) {
                    setBuktiError('Format file tidak didukung. Gunakan file PDF (.pdf), Word (.doc, .docx), atau Excel (.xls, .xlsx).');
                    return false;
                }

                if (file.size > maxBytes) {
                    setBuktiError('Ukuran file maksimal 10 MB.');
                    return false;
                }

                setBuktiError('');
                return true;
            }

            if (buktiInput) {
                buktiInput.addEventListener('change', function () {
                    renderBuktiPreview();
                    validateBuktiInput();
                });
            }

            const nikInput = document.getElementById('nik');
            if (nikInput) {
                nikInput.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 16);
                });
            }

            if (form) {
                form.addEventListener('submit', function (e) {
                    let valid = true;

                    // Semua field teks/tanggal bersifat opsional; hanya validasi format jika diisi
                    ['tempat_lahir', 'tanggal_lahir', 'alamat_rumah', 'no_telepon', 'nik', 'jfa_jabatan', 'jfa_tmt'].forEach(function (id) {
                        setFieldError(id, '');
                    });

                    const tglVal = tglHidden ? String(tglHidden.value || '').trim() : '';
                    if (tglVal !== '' && !/^\d{4}-\d{2}-\d{2}$/.test(tglVal)) {
                        setFieldError('tanggal_lahir', 'Format tanggal lahir tidak valid.');
                        valid = false;
                    }

                    const tmtVal = tmtHidden ? String(tmtHidden.value || '').trim() : '';
                    if (tmtVal !== '' && !/^\d{4}-\d{2}-\d{2}$/.test(tmtVal)) {
                        setFieldError('jfa_tmt', 'Format TMT tidak valid.');
                        valid = false;
                    }

                    const nikVal = nikInput ? String(nikInput.value || '').trim() : '';
                    if (nikVal !== '' && !/^\d{16}$/.test(nikVal)) {
                        setFieldError('nik', 'NIK (KTP) harus terdiri dari tepat 16 digit angka.');
                        valid = false;
                    }

                    const hpEl = document.getElementById('no_telepon');
                    const hpVal = hpEl ? String(hpEl.value || '').trim() : '';
                    if (hpVal !== '' && !/^[0-9+\-\s()]{8,25}$/.test(hpVal)) {
                        setFieldError('no_telepon', 'Format No Handphone tidak valid (gunakan 8–25 digit angka).');
                        valid = false;
                    }

                    // Hanya bukti dokumen yang wajib diunggah
                    if (!validateBuktiInput()) {
                        valid = false;
                    }

                    if (!valid) {
                        e.preventDefault();
                        const firstErr = form.querySelector('[id^="err_"][style*="display: block"], [id^="err_"][style*="display: flex"]');
                        if (firstErr) {
                            firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }
                });
            }
        })();
    </script>
</body>

</html>