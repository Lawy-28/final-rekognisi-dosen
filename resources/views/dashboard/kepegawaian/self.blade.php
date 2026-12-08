<x-header></x-header>

@php
    $hasBukti = $kepegawaian && $kepegawaian->hasBukti();
    $missingFields = $kepegawaian ? $kepegawaian->missingFields($dosen) : ['Semua data kepegawaian'];
    $isComplete = $kepegawaian && empty($missingFields);
    $openFormByDefault = !$hasBukti || $errors->any();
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
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; background-color: #48A6A7; color: #ffffff; font-size: 14px; font-weight: 600; border: none; cursor: pointer; transition: background-color 0.2s;"
                        onmouseover="this.style.backgroundColor='#006A71'"
                        onmouseout="this.style.backgroundColor='#48A6A7'">
                        <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span
                            id="btnToggleFormLabel">{{ $isComplete ? 'Edit Data Kepegawaian' : 'Lengkapi Data Kepegawaian' }}</span>
                    </button>
                </div>

                <!-- Tabel 1 Baris Sesuai Kolom Kepegawaian -->
                <div class="overflow-x-auto" style="border: 1px solid #cbd5e1; border-radius: 12px;">
                    <table class="w-full text-sm text-left text-gray-700"
                        style="border-collapse: collapse; min-width: 1120px;">
                        <thead
                            style="background-color: #9ACBD0; color: #1e293b; font-size: 12px; font-weight: 700; text-transform: uppercase;">
                            <tr>
                                <th rowspan="2"
                                    style="padding: 12px 10px; border: 1px solid #7fb3b8; text-align: center; width: 48px;">
                                    No</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 165px;">
                                    Nama Dosen</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 165px;">
                                    Tempat Tgl Lahir</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 200px;">
                                    Alamat Rumah Saat ini</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 150px;">
                                    NIK (KTP)</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 130px;">
                                    No Handphone</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 135px;">
                                    Nomor Serdos</th>
                                <th colspan="2" style="padding: 10px 12px; border: 1px solid #7fb3b8; text-align: center;">
                                    Jabatan Fungsional Akademik (JFA)</th>
                                <th rowspan="2"
                                    style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 190px;">
                                    Keterangan</th>
                            </tr>
                            <tr style="background-color: #b4dce0;">
                                <th
                                    style="padding: 9px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 140px;">
                                    Jabatan</th>
                                <th
                                    style="padding: 9px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 145px;">
                                    TMT (Terhitung Mulai Tanggal)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background-color: #ffffff;">
                                <td
                                    style="padding: 14px 10px; border: 1px solid #e2e8f0; text-align: center; font-weight: 600;">
                                    1</td>
                                <td
                                    style="padding: 14px 12px; border: 1px solid #e2e8f0; font-weight: 600; color: #0f172a;">
                                    {{ $dosen->nama_lengkap ?: '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0;">
                                    {{ $kepegawaian ? $kepegawaian->formattedTempatTanggalLahir() : '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0; white-space: pre-line;">
                                    {{ $kepegawaian?->alamat_rumah ?: '-' }}
                                </td>
                                <td
                                    style="padding: 14px 12px; border: 1px solid #e2e8f0; font-family: monospace; font-size: 13px;">
                                    {{ $kepegawaian?->nik ?: '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0;">
                                    {{ $dosen->no_telepon ?: '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0;">
                                    {{ $kepegawaian?->nomor_serdos ?: '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0;">
                                    {{ $kepegawaian?->jfa_jabatan ?: '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0; text-align: center;">
                                    {{ $kepegawaian ? $kepegawaian->formattedTmt() : '-' }}
                                </td>
                                <td style="padding: 14px 12px; border: 1px solid #e2e8f0;">
                                    @if ($hasBukti)
                                        <div style="display: flex; flex-direction: column; gap: 6px;">
                                            <a href="{{ route('kepegawaian.bukti.download', $dosen->id) }}"
                                                style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 8px; background-color: #e0f4f5; color: #006A71; font-size: 12px; font-weight: 600; text-decoration: none; border: 1px solid #9ACBD0; word-break: break-all;">
                                                <svg style="width: 15px; height: 15px; flex-shrink: 0;" fill="none"
                                                    stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                <span>{{ $kepegawaian->bukti_nama_asli }}</span>
                                            </a>
                                            @if (strtolower((string) $kepegawaian->bukti_mime) === 'application/pdf')
                                                <a href="{{ route('kepegawaian.bukti.download', ['dosen' => $dosen->id, 'inline' => 1]) }}"
                                                    target="_blank" rel="noopener noreferrer"
                                                    style="font-size: 11px; color: #457B9D; text-decoration: underline;">
                                                    Lihat PDF di tab baru
                                                </a>
                                            @endif
                                            @if (!empty($kepegawaian->keterangan))
                                                <span style="font-size: 12px; color: #475569;">{{ $kepegawaian->keterangan }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span style="font-size: 12px; color: #dc2626; font-weight: 500;">Belum ada file
                                            bukti</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if ($kepegawaian?->updated_at)
                    <p style="margin-top: 10px; font-size: 12px; color: #64748b;">
                        Terakhir diperbarui: {{ $kepegawaian->updated_at->format('d-m-Y H:i') }}
                    </p>
                @endif
            </div>

            <!-- Form Isi / Edit Data Kepegawaian Pribadi -->
            <div id="panelFormKepegawaian" class="bg-white rounded-2xl shadow-lg p-6 mt-6"
                style="{{ $openFormByDefault ? '' : 'display: none;' }}">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0;">
                    <div>
                        <h3 style="font-size: 17px; font-weight: 700; color: #006A71; margin: 0;">
                            Formulir Data Kepegawaian
                        </h3>
                        <p style="font-size: 13px; color: #64748b; margin-top: 3px;">
                            Hanya <strong>Bukti Dokumen</strong> (<span style="color: #dc2626; font-weight: 700;">*</span>) yang wajib diunggah. Kolom lain bersifat opsional, namun status akan menjadi <strong>Tidak Lengkap</strong> jika belum terisi semua.
                        </p>
                    </div>
                </div>

                <form id="formKepegawaianSelf" action="{{ route('kepegawaian.self.update') }}" method="POST"
                    enctype="multipart/form-data" novalidate>
                    @csrf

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

                        <!-- Tanggal Lahir (3 Dropdown: Bulan, Tanggal, Tahun) -->
                        @php
                            $oldTglLahir = old('tanggal_lahir', $kepegawaian?->tanggal_lahir?->format('Y-m-d'));
                            $tglParts = is_string($oldTglLahir) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $oldTglLahir, $tm)
                                ? ['y' => $tm[1], 'm' => $tm[2], 'd' => $tm[3]]
                                : ['y' => '', 'm' => '', 'd' => ''];
                            $daftarBulan = [
                                '01' => 'Januari',
                                '02' => 'Februari',
                                '03' => 'Maret',
                                '04' => 'April',
                                '05' => 'Mei',
                                '06' => 'Juni',
                                '07' => 'Juli',
                                '08' => 'Agustus',
                                '09' => 'September',
                                '10' => 'Oktober',
                                '11' => 'November',
                                '12' => 'Desember',
                            ];
                            $borderTgl = $errors->has('tanggal_lahir') ? '#dc2626' : '#94a3b8';
                        @endphp
                        <div>
                            <label
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                Tanggal Lahir
                            </label>
                            <input type="hidden" id="tanggal_lahir" name="tanggal_lahir" value="{{ $oldTglLahir ?? '' }}">
                            <div style="display: grid; grid-template-columns: 1.25fr 0.85fr 1fr; gap: 8px;">
                                <select id="tgl_lahir_bulan" aria-label="Bulan Lahir" autocomplete="off"
                                    style="width: 100%; padding: 10px 8px; border-radius: 8px; border: 1px solid {{ $borderTgl }}; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                    <option value="">Bulan</option>
                                    @foreach ($daftarBulan as $num => $namaBulan)
                                        <option value="{{ $num }}" {{ $tglParts['m'] === $num ? 'selected' : '' }}>
                                            {{ $namaBulan }}</option>
                                    @endforeach
                                </select>
                                <select id="tgl_lahir_hari" aria-label="Tanggal Lahir" autocomplete="off"
                                    style="width: 100%; padding: 10px 8px; border-radius: 8px; border: 1px solid {{ $borderTgl }}; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                    <option value="">Tgl</option>
                                    @for ($day = 1; $day <= 31; $day++)
                                        @php $dayPad = str_pad((string) $day, 2, '0', STR_PAD_LEFT); @endphp
                                        <option value="{{ $dayPad }}" {{ $tglParts['d'] === $dayPad ? 'selected' : '' }}>
                                            {{ $day }}</option>
                                    @endfor
                                </select>
                                <select id="tgl_lahir_tahun" aria-label="Tahun Lahir" autocomplete="off"
                                    style="width: 100%; padding: 10px 8px; border-radius: 8px; border: 1px solid {{ $borderTgl }}; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                    <option value="">Tahun</option>
                                    @for ($yr = (int) date('Y'); $yr >= 1940; $yr--)
                                        <option value="{{ $yr }}" {{ $tglParts['y'] === (string) $yr ? 'selected' : '' }}>
                                            {{ $yr }}</option>
                                    @endfor
                                </select>
                            </div>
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
                                value="{{ old('nik', $kepegawaian?->nik) }}" placeholder="16 digit angka NIK sesuai KTP"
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
                                placeholder="Masukkan Nomor Sertifikasi Dosen (jika ada)"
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
                                placeholder="Contoh: Asisten Ahli, Lektor, Lektor Kepala, Guru Besar"
                                style="width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('jfa_jabatan') ? '#dc2626' : '#94a3b8' }}; font-size: 14px; background-color: #ffffff;">
                            <p id="err_jfa_jabatan"
                                style="font-size: 12px; color: #dc2626; margin-top: 4px; {{ $errors->has('jfa_jabatan') ? '' : 'display: none;' }}">
                                {{ $errors->first('jfa_jabatan') }}
                            </p>
                        </div>

                        <!-- JFA - TMT (3 Dropdown: Bulan, Tanggal, Tahun) -->
                        @php
                            $oldTmt = old('jfa_tmt', $kepegawaian?->jfa_tmt?->format('Y-m-d'));
                            $tmtParts = is_string($oldTmt) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $oldTmt, $tmtM)
                                ? ['y' => $tmtM[1], 'm' => $tmtM[2], 'd' => $tmtM[3]]
                                : ['y' => '', 'm' => '', 'd' => ''];
                            $borderTmt = $errors->has('jfa_tmt') ? '#dc2626' : '#94a3b8';
                        @endphp
                        <div>
                            <label
                                style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                                JFA - TMT (Terhitung Mulai Tanggal)
                            </label>
                            <input type="hidden" id="jfa_tmt" name="jfa_tmt" value="{{ $oldTmt ?? '' }}">
                            <div style="display: grid; grid-template-columns: 1.25fr 0.85fr 1fr; gap: 8px;">
                                <select id="jfa_tmt_bulan" aria-label="Bulan TMT" autocomplete="off"
                                    style="width: 100%; padding: 10px 8px; border-radius: 8px; border: 1px solid {{ $borderTmt }}; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                    <option value="">Bulan</option>
                                    @foreach ($daftarBulan as $num => $namaBulan)
                                        <option value="{{ $num }}" {{ $tmtParts['m'] === $num ? 'selected' : '' }}>
                                            {{ $namaBulan }}</option>
                                    @endforeach
                                </select>
                                <select id="jfa_tmt_hari" aria-label="Tanggal TMT" autocomplete="off"
                                    style="width: 100%; padding: 10px 8px; border-radius: 8px; border: 1px solid {{ $borderTmt }}; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                    <option value="">Tgl</option>
                                    @for ($day = 1; $day <= 31; $day++)
                                        @php $dayPad = str_pad((string) $day, 2, '0', STR_PAD_LEFT); @endphp
                                        <option value="{{ $dayPad }}" {{ $tmtParts['d'] === $dayPad ? 'selected' : '' }}>
                                            {{ $day }}</option>
                                    @endfor
                                </select>
                                <select id="jfa_tmt_tahun" aria-label="Tahun TMT" autocomplete="off"
                                    style="width: 100%; padding: 10px 8px; border-radius: 8px; border: 1px solid {{ $borderTmt }}; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                    <option value="">Tahun</option>
                                    @for ($yr = (int) date('Y'); $yr >= 1960; $yr--)
                                        <option value="{{ $yr }}" {{ $tmtParts['y'] === (string) $yr ? 'selected' : '' }}>
                                            {{ $yr }}</option>
                                    @endfor
                                </select>
                            </div>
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
                        <p style="font-size: 12px; color: #64748b; margin-bottom: 10px;">
                            Unggah dokumen pendukung kepegawaian dalam format <strong>PDF (.pdf)</strong>, <strong>Word
                                (.doc, .docx)</strong>, atau <strong>Excel (.xls, .xlsx)</strong>, maksimal 10 MB.
                        </p>

                        @if ($hasBukti)
                            <div
                                style="margin-bottom: 10px; padding: 8px 12px; border-radius: 8px; background-color: #ecfdf5; border: 1px solid #a7f3d0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;">
                                <span style="font-size: 12px; color: #065f46; font-weight: 600;">
                                    File bukti tersimpan: {{ $kepegawaian->bukti_nama_asli }}
                                    @if ($kepegawaian->formattedBuktiSize())
                                        ({{ $kepegawaian->formattedBuktiSize() }})
                                    @endif
                                </span>
                                <a href="{{ route('kepegawaian.bukti.download', $dosen->id) }}"
                                    style="font-size: 12px; color: #006A71; font-weight: 600; text-decoration: underline;">
                                    Unduh File Saat Ini
                                </a>
                            </div>
                        @endif

                        <input type="file" id="bukti" name="bukti"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            data-has-existing="{{ $hasBukti ? '1' : '0' }}"
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('bukti') ? '#dc2626' : '#94a3b8' }}; background-color: #ffffff; font-size: 13px;">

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

                    <div style="margin-top: 22px; display: flex; justify-content: flex-end; gap: 10px;">
                        @if ($isComplete)
                            <button type="button" id="btnBatalFormSelf"
                                style="padding: 10px 18px; border-radius: 10px; border: 1px solid #cbd5e1; background-color: #ffffff; color: #475569; font-size: 14px; font-weight: 600; cursor: pointer;">
                                Tutup
                            </button>
                        @endif
                        <button type="submit" id="btnSimpanKepegawaianSelf"
                            style="padding: 10px 22px; border-radius: 10px; border: none; background-color: #006A71; color: #ffffff; font-size: 14px; font-weight: 600; cursor: pointer;">
                            Simpan Data Kepegawaian
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </main>

    <script>
        (function () {
            const allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
            const maxBytes = 10 * 1024 * 1024;

            const toggleBtn = document.getElementById('btnToggleFormKepegawaian');
            const cancelBtn = document.getElementById('btnBatalFormSelf');
            const panel = document.getElementById('panelFormKepegawaian');
            const form = document.getElementById('formKepegawaianSelf');
            const buktiInput = document.getElementById('bukti');
            const buktiBox = document.getElementById('buktiContainerSelf');
            const errBukti = document.getElementById('err_bukti');
            const errBuktiText = document.getElementById('err_bukti_text');

            if (toggleBtn && panel) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = panel.style.display === 'none';
                    panel.style.display = isHidden ? 'block' : 'none';
                    if (isHidden) {
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }

            if (cancelBtn && panel) {
                cancelBtn.addEventListener('click', function () {
                    panel.style.display = 'none';
                });
            }

            const tglBulan = document.getElementById('tgl_lahir_bulan');
            const tglHari = document.getElementById('tgl_lahir_hari');
            const tglTahun = document.getElementById('tgl_lahir_tahun');
            const tglHidden = document.getElementById('tanggal_lahir');

            const tmtBulan = document.getElementById('jfa_tmt_bulan');
            const tmtHari = document.getElementById('jfa_tmt_hari');
            const tmtTahun = document.getElementById('jfa_tmt_tahun');
            const tmtHidden = document.getElementById('jfa_tmt');

            function syncDateDropdowns(bulanEl, hariEl, tahunEl, hiddenEl) {
                if (!bulanEl || !hariEl || !tahunEl || !hiddenEl) return;
                const m = bulanEl.value;
                const y = tahunEl.value;

                if (m) {
                    const yearNum = y ? parseInt(y, 10) : 2000;
                    const maxDays = new Date(yearNum, parseInt(m, 10), 0).getDate();
                    Array.from(hariEl.options).forEach(function (opt) {
                        if (!opt.value) return;
                        const dNum = parseInt(opt.value, 10);
                        opt.disabled = dNum > maxDays;
                        opt.hidden = dNum > maxDays;
                    });
                    if (hariEl.value && parseInt(hariEl.value, 10) > maxDays) {
                        hariEl.value = '';
                    }
                } else {
                    Array.from(hariEl.options).forEach(function (opt) {
                        opt.disabled = false;
                        opt.hidden = false;
                    });
                }

                const d = hariEl.value;
                hiddenEl.value = (y && m && d) ? (y + '-' + m + '-' + d) : '';
            }

            function syncSelfBirthDate() {
                syncDateDropdowns(tglBulan, tglHari, tglTahun, tglHidden);
            }

            function syncSelfTmtDate() {
                syncDateDropdowns(tmtBulan, tmtHari, tmtTahun, tmtHidden);
            }

            if (tglBulan && tglHari && tglTahun) {
                [tglBulan, tglHari, tglTahun].forEach(function (sel) {
                    sel.addEventListener('change', function () {
                        syncSelfBirthDate();
                        if (tglHidden.value) setFieldError('tanggal_lahir', '');
                    });
                });
                syncSelfBirthDate();
            }

            if (tmtBulan && tmtHari && tmtTahun) {
                [tmtBulan, tmtHari, tmtTahun].forEach(function (sel) {
                    sel.addEventListener('change', function () {
                        syncSelfTmtDate();
                        if (tmtHidden.value) setFieldError('jfa_tmt', '');
                    });
                });
                syncSelfTmtDate();
            }

            function setFieldError(id, msg) {
                const input = document.getElementById(id);
                const errEl = document.getElementById('err_' + id);
                if (!errEl) return;
                const targets = id === 'tanggal_lahir'
                    ? [tglBulan, tglHari, tglTahun].filter(Boolean)
                    : (id === 'jfa_tmt'
                        ? [tmtBulan, tmtHari, tmtTahun].filter(Boolean)
                        : (input ? [input] : []));
                if (msg) {
                    targets.forEach(function (el) { el.style.borderColor = '#dc2626'; });
                    errEl.textContent = msg;
                    errEl.style.display = 'block';
                } else {
                    targets.forEach(function (el) { el.style.borderColor = '#94a3b8'; });
                    errEl.textContent = '';
                    errEl.style.display = 'none';
                }
            }

            function setBuktiError(msg) {
                if (!errBukti || !errBuktiText || !buktiInput) return;
                if (msg) {
                    errBuktiText.textContent = msg;
                    errBukti.style.display = 'flex';
                    buktiInput.style.borderColor = '#dc2626';
                    if (buktiBox) buktiBox.style.borderColor = '#fca5a5';
                } else {
                    errBuktiText.textContent = '';
                    errBukti.style.display = 'none';
                    buktiInput.style.borderColor = '#94a3b8';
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
                buktiInput.addEventListener('change', validateBuktiInput);
            }

            const nikInput = document.getElementById('nik');
            if (nikInput) {
                nikInput.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 16);
                });
            }

            if (form) {
                form.addEventListener('submit', function (e) {
                    syncSelfBirthDate();
                    syncSelfTmtDate();
                    let valid = true;

                    // Semua field teks/tanggal bersifat opsional; hanya validasi format jika diisi
                    ['tempat_lahir', 'tanggal_lahir', 'alamat_rumah', 'no_telepon', 'nik', 'jfa_jabatan', 'jfa_tmt'].forEach(function (id) {
                        setFieldError(id, '');
                    });

                    // Jika dropdown tanggal diisi sebagian (1 atau 2 dari 3), minta dilengkapi atau dikosongkan semua
                    const tglFilledCount = [tglBulan, tglHari, tglTahun].filter(function (el) { return el && el.value !== ''; }).length;
                    if (tglFilledCount > 0 && tglFilledCount < 3) {
                        setFieldError('tanggal_lahir', 'Lengkapi Bulan, Tanggal, dan Tahun lahir, atau kosongkan ketiganya.');
                        valid = false;
                    }

                    const tmtFilledCount = [tmtBulan, tmtHari, tmtTahun].filter(function (el) { return el && el.value !== ''; }).length;
                    if (tmtFilledCount > 0 && tmtFilledCount < 3) {
                        setFieldError('jfa_tmt', 'Lengkapi Bulan, Tanggal, dan Tahun TMT, atau kosongkan ketiganya.');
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