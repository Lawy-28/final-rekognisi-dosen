<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Data Kepegawaian Dosen" description="Kelola dan pantau data kepegawaian seluruh dosen terdaftar" />

        @if (session('success'))
            <div style="margin-top: 20px; padding: 14px 18px; border-radius: 12px; background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500;">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Ringkasan Statistik Kepegawaian -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-top: 24px;">
            <div class="bg-white rounded-2xl shadow-lg p-5" style="border-top: 4px solid #006A71;">
                <p style="font-size: 12px; font-weight: 600; text-transform: uppercase; color: #64748b; margin: 0;">Total Dosen Terdaftar</p>
                <p id="statTotalDosen" style="font-size: 28px; font-weight: 700; color: #0f172a; margin-top: 6px; margin-bottom: 0;">{{ $totalDosen }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow-lg p-5" style="border-top: 4px solid #16a34a;">
                <p style="font-size: 12px; font-weight: 600; text-transform: uppercase; color: #64748b; margin: 0;">Data Lengkap</p>
                <p id="statTotalLengkap" style="font-size: 28px; font-weight: 700; color: #15803d; margin-top: 6px; margin-bottom: 0;">{{ $totalLengkap }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow-lg p-5" style="border-top: 4px solid #d97706;">
                <p style="font-size: 12px; font-weight: 600; text-transform: uppercase; color: #64748b; margin: 0;">Tidak Lengkap</p>
                <p id="statTotalBelum" style="font-size: 28px; font-weight: 700; color: #b45309; margin-top: 6px; margin-bottom: 0;">{{ $totalBelumLengkap }}</p>
            </div>
        </div>

        <!-- Tabel Data Kepegawaian Semua Dosen -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
            <!-- Toolbar Pencarian, Filter Status, & Ekspor Excel -->
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 20px;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                    <div style="position: relative; min-width: 260px;">
                        <input type="text" id="searchKepegawaian" autocomplete="off"
                            placeholder="Cari nama dosen, JFA, serdos, alamat..."
                            style="width: 100%; padding: 9px 36px 9px 14px; border-radius: 10px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff;">
                        <svg style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); width: 17px; height: 17px; color: #006A71; pointer-events: none;" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z" clip-rule="evenodd" />
                        </svg>
                    </div>

                    <select id="filterStatusKepegawaian" autocomplete="off"
                        style="height: 40px; min-width: 175px; padding: 0 12px; border-radius: 10px; border: 2px solid #48A6A7; font-size: 14px; background-color: #ffffff; color: #334155;">
                        <option value="semua">Semua Status Data</option>
                        <option value="lengkap">Lengkap</option>
                        <option value="belum_lengkap">Tidak Lengkap</option>
                    </select>
                </div>

                <a id="btnExportKepegawaian" href="{{ route('kepegawaian.admin.export') }}"
                    style="display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 10px; background-color: #5F9AB8; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none;">
                    <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Ekspor Excel</span>
                </a>
            </div>

            <div class="overflow-x-auto" style="border: 1px solid #cbd5e1; border-radius: 12px;">
                <table class="w-full text-sm text-left text-gray-700" style="border-collapse: collapse; min-width: 1220px;">
                    <thead style="background-color: #9ACBD0; color: #1e293b; font-size: 12px; font-weight: 700; text-transform: uppercase;">
                        <tr>
                            <th rowspan="2" style="padding: 12px 10px; border: 1px solid #7fb3b8; text-align: center; width: 48px;">No</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 160px;">Nama Dosen</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 155px;">Tempat Tgl Lahir</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 190px;">Alamat Rumah Saat ini</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 145px;">NIK (KTP)</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 125px;">No Handphone</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 130px;">Nomor Serdos</th>
                            <th colspan="2" style="padding: 10px 12px; border: 1px solid #7fb3b8; text-align: center;">Jabatan Fungsional Akademik (JFA)</th>
                            <th rowspan="2" style="padding: 12px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 185px;">Keterangan</th>
                            <th rowspan="2" style="padding: 12px 10px; border: 1px solid #7fb3b8; text-align: center; width: 92px;">Aksi</th>
                        </tr>
                        <tr style="background-color: #b4dce0;">
                            <th style="padding: 9px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 135px;">Jabatan</th>
                            <th style="padding: 9px 12px; border: 1px solid #7fb3b8; text-align: center; min-width: 140px;">TMT (Terhitung Mulai Tanggal)</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyKepegawaianAdmin">
                        @forelse ($dosenList as $d)
                            @php
                                $kp = $d->dataKepegawaian;
                                $hasBukti = $kp && $kp->hasBukti();
                            @endphp
                            <tr style="background-color: #ffffff;">
                                <td style="padding: 12px 10px; border: 1px solid #e2e8f0; text-align: center;">{{ $loop->iteration }}</td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0; font-weight: 600; color: #0f172a;">
                                    {{ $d->nama_lengkap ?: '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0;">
                                    {{ $kp ? $kp->formattedTempatTanggalLahir() : '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0; white-space: pre-line;">
                                    {{ $kp?->alamat_rumah ?: '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0; font-family: monospace; font-size: 13px;">
                                    {{ $kp?->nik ?: '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0;">
                                    {{ $d->no_telepon ?: '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0;">
                                    {{ $kp?->nomor_serdos ?: '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0;">
                                    {{ $kp?->jfa_jabatan ?: '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0; text-align: center;">
                                    {{ $kp ? $kp->formattedTmt() : '-' }}
                                </td>
                                <td style="padding: 12px 12px; border: 1px solid #e2e8f0;">
                                    @if ($hasBukti)
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <a href="{{ route('kepegawaian.bukti.download', $d->id) }}"
                                                style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 9px; border-radius: 7px; background-color: #e0f4f5; color: #006A71; font-size: 12px; font-weight: 600; text-decoration: none; border: 1px solid #9ACBD0; word-break: break-all;">
                                                <span>{{ $kp->bukti_nama_asli }}</span>
                                            </a>
                                            @if (!empty($kp->keterangan))
                                                <span style="font-size: 12px; color: #475569;">{{ $kp->keterangan }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span style="font-size: 12px; color: #94a3b8;">Belum ada bukti</span>
                                    @endif
                                </td>
                                <td style="padding: 12px 10px; border: 1px solid #e2e8f0; text-align: center;">
                                    <button type="button"
                                        class="btn-edit-kepegawaian"
                                        data-dosen-id="{{ $d->id }}"
                                        style="display: inline-flex; align-items: center; gap: 5px; padding: 7px 12px; border-radius: 8px; background-color: #48A6A7; color: #ffffff; font-size: 12px; font-weight: 600; border: none; cursor: pointer;">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" style="padding: 24px; text-align: center; color: #64748b;">
                                    Belum ada data dosen terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Edit Data Kepegawaian (Khusus Admin) -->
    <div id="modalEditKepegawaian"
        style="display: none; position: fixed; inset: 0; z-index: 60; background-color: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 16px; overflow-y: auto;">
        <div style="background-color: #ffffff; border-radius: 16px; width: 100%; max-width: 760px; max-height: 92vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 18px 24px; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; background-color: #ffffff; z-index: 5;">
                <div>
                    <h3 style="font-size: 17px; font-weight: 700; color: #006A71; margin: 0;">Edit Data Kepegawaian Dosen</h3>
                    <p id="modalNamaDosenSubtitle" style="font-size: 13px; color: #64748b; margin: 3px 0 0 0;"></p>
                </div>
                <button type="button" id="btnCloseModalKepegawaian"
                    style="width: 34px; height: 34px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #f8fafc; color: #475569; font-size: 18px; cursor: pointer;">
                    &times;
                </button>
            </div>

            <form id="formKepegawaianAdmin" enctype="multipart/form-data" style="padding: 20px 24px;" novalidate>
                @csrf
                <input type="hidden" id="admin_dosen_id" value="">

                <!-- Info Draft Isian Dipulihkan -->
                <div id="adminDraftBanner"
                    style="display: none; margin-bottom: 16px; padding: 10px 14px; border-radius: 10px; background-color: #e0f4f5; border: 1px solid #9ACBD0; color: #006A71; font-size: 12.5px; font-weight: 600; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <span style="display: inline-flex; align-items: center; gap: 7px;">
                        <svg style="width: 16px; height: 16px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Draft isian sebelumnya dipulihkan secara otomatis.</span>
                    </span>
                    <button type="button" id="btnDiscardAdminDraft"
                        style="padding: 4px 10px; border-radius: 6px; border: 1px solid #006A71; background-color: #ffffff; color: #006A71; font-size: 12px; font-weight: 600; cursor: pointer;">
                        Reset ke Data Tersimpan
                    </button>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Nama Dosen</label>
                        <input type="text" id="admin_nama_dosen" readonly
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #f1f5f9; color: #475569; font-size: 14px;">
                    </div>

                    <div>
                        <label for="admin_no_telepon" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            No Handphone
                        </label>
                        <input type="text" id="admin_no_telepon" name="no_telepon" placeholder="Contoh: 081234567890"
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px;">
                        <p id="admin_err_no_telepon" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>

                    <div>
                        <label for="admin_tempat_lahir" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            Tempat Lahir
                        </label>
                        <input type="text" id="admin_tempat_lahir" name="tempat_lahir" placeholder="Contoh: Jakarta"
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px;">
                        <p id="admin_err_tempat_lahir" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            Tanggal Lahir
                        </label>
                        <input type="hidden" id="admin_tanggal_lahir" name="tanggal_lahir" value="">
                        <div style="display: grid; grid-template-columns: 1.25fr 0.85fr 1fr; gap: 8px;">
                            <select id="admin_tgl_lahir_bulan" aria-label="Bulan Lahir" autocomplete="off"
                                style="width: 100%; padding: 9px 8px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                <option value="">Bulan</option>
                                <option value="01">Januari</option>
                                <option value="02">Februari</option>
                                <option value="03">Maret</option>
                                <option value="04">April</option>
                                <option value="05">Mei</option>
                                <option value="06">Juni</option>
                                <option value="07">Juli</option>
                                <option value="08">Agustus</option>
                                <option value="09">September</option>
                                <option value="10">Oktober</option>
                                <option value="11">November</option>
                                <option value="12">Desember</option>
                            </select>
                            <select id="admin_tgl_lahir_hari" aria-label="Tanggal Lahir" autocomplete="off"
                                style="width: 100%; padding: 9px 8px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                <option value="">Tgl</option>
                                @for ($day = 1; $day <= 31; $day++)
                                    @php $dayPad = str_pad((string) $day, 2, '0', STR_PAD_LEFT); @endphp
                                    <option value="{{ $dayPad }}">{{ $day }}</option>
                                @endfor
                            </select>
                            <select id="admin_tgl_lahir_tahun" aria-label="Tahun Lahir" autocomplete="off"
                                style="width: 100%; padding: 9px 8px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                <option value="">Tahun</option>
                                @for ($yr = (int) date('Y'); $yr >= 1940; $yr--)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endfor
                            </select>
                        </div>
                        <p id="admin_err_tanggal_lahir" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>

                    <div>
                        <label for="admin_nik" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            NIK (KTP)
                        </label>
                        <input type="text" id="admin_nik" name="nik" maxlength="16" inputmode="numeric" placeholder="16 digit angka NIK"
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; font-family: monospace;">
                        <p id="admin_err_nik" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>

                    <div>
                        <label for="admin_nomor_serdos" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            Nomor Serdos
                        </label>
                        <input type="text" id="admin_nomor_serdos" name="nomor_serdos" placeholder="Nomor Sertifikasi Dosen (jika ada)"
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px;">
                        <p id="admin_err_nomor_serdos" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>

                    <div>
                        <label for="admin_jfa_jabatan" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            JFA - Jabatan
                        </label>
                        <input type="text" id="admin_jfa_jabatan" name="jfa_jabatan" placeholder="Contoh: Asisten Ahli / Lektor / Guru Besar"
                            style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px;">
                        <p id="admin_err_jfa_jabatan" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                            JFA - TMT (Terhitung Mulai Tanggal)
                        </label>
                        <input type="hidden" id="admin_jfa_tmt" name="jfa_tmt" value="">
                        <div style="display: grid; grid-template-columns: 1.25fr 0.85fr 1fr; gap: 8px;">
                            <select id="admin_jfa_tmt_bulan" aria-label="Bulan TMT" autocomplete="off"
                                style="width: 100%; padding: 9px 8px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                <option value="">Bulan</option>
                                <option value="01">Januari</option>
                                <option value="02">Februari</option>
                                <option value="03">Maret</option>
                                <option value="04">April</option>
                                <option value="05">Mei</option>
                                <option value="06">Juni</option>
                                <option value="07">Juli</option>
                                <option value="08">Agustus</option>
                                <option value="09">September</option>
                                <option value="10">Oktober</option>
                                <option value="11">November</option>
                                <option value="12">Desember</option>
                            </select>
                            <select id="admin_jfa_tmt_hari" aria-label="Tanggal TMT" autocomplete="off"
                                style="width: 100%; padding: 9px 8px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                <option value="">Tgl</option>
                                @for ($day = 1; $day <= 31; $day++)
                                    @php $dayPad = str_pad((string) $day, 2, '0', STR_PAD_LEFT); @endphp
                                    <option value="{{ $dayPad }}">{{ $day }}</option>
                                @endfor
                            </select>
                            <select id="admin_jfa_tmt_tahun" aria-label="Tahun TMT" autocomplete="off"
                                style="width: 100%; padding: 9px 8px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px; background-color: #ffffff; color: #0f172a;">
                                <option value="">Tahun</option>
                                @for ($yr = (int) date('Y'); $yr >= 1960; $yr--)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endfor
                            </select>
                        </div>
                        <p id="admin_err_jfa_tmt" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                    </div>
                </div>

                <div style="margin-top: 16px;">
                    <label for="admin_alamat_rumah" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">
                        Alamat Rumah Saat ini
                    </label>
                    <textarea id="admin_alamat_rumah" name="alamat_rumah" rows="3" placeholder="Alamat domisili lengkap saat ini"
                        style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-size: 14px;"></textarea>
                    <p id="admin_err_alamat_rumah" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"></p>
                </div>

                <div id="adminBuktiContainer" style="margin-top: 16px; padding: 14px; border-radius: 10px; background-color: #f8fafc; border: 1px solid #cbd5e1;">
                    <label for="admin_bukti" style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 5px;">
                        Keterangan — Upload Bukti Dokumen <span style="color: #dc2626;">* (Wajib)</span>
                    </label>
                    <p style="font-size: 12px; color: #64748b; margin-bottom: 8px;">
                        Format yang didukung: <strong>PDF (.pdf)</strong>, <strong>Word (.doc, .docx)</strong>, atau <strong>Excel (.xls, .xlsx)</strong>, maks. 10 MB.
                    </p>

                    <div id="adminExistingBuktiInfo" style="display: none; margin-bottom: 8px; padding: 8px 10px; border-radius: 8px; background-color: #ecfdf5; border: 1px solid #a7f3d0; font-size: 12px; color: #065f46; font-weight: 600;"></div>

                    <input type="file" id="admin_bukti" name="bukti"
                        accept=".pdf,.doc,.docx,.xls,.xlsx"
                        data-has-existing="0"
                        style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #94a3b8; background-color: #ffffff; font-size: 13px;">

                    <div id="admin_err_bukti" role="alert"
                        style="display: none; margin-top: 8px; padding: 8px 12px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px; font-weight: 600; align-items: center; gap: 6px;">
                        <svg style="width: 16px; height: 16px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                        </svg>
                        <span id="admin_err_bukti_text"></span>
                    </div>

                    <div style="margin-top: 10px;">
                        <label for="admin_keterangan" style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">
                            Catatan Keterangan Tambahan (Opsional)
                        </label>
                        <input type="text" id="admin_keterangan" name="keterangan" placeholder="Catatan singkat (opsional)"
                            style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #cbd5e1; background-color: #ffffff; font-size: 13px;">
                    </div>
                </div>

                <div style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" id="btnCancelModalKepegawaian"
                        style="padding: 9px 16px; border-radius: 9px; border: 1px solid #cbd5e1; background-color: #ffffff; color: #475569; font-size: 14px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitAdminKepegawaian"
                        style="padding: 9px 20px; border-radius: 9px; border: none; background-color: #006A71; color: #ffffff; font-size: 14px; font-weight: 600; cursor: pointer;">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            const allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
            const maxBytes = 10 * 1024 * 1024;
            const searchUrl = @json(route('kepegawaian.admin.search'));
            const exportBaseUrl = @json(route('kepegawaian.admin.export'));
            const showBaseUrl = @json(url('/kepegawaian/admin/dosen'));
            const csrfToken = @json(csrf_token());

            const modal = document.getElementById('modalEditKepegawaian');
            const form = document.getElementById('formKepegawaianAdmin');
            const searchInput = document.getElementById('searchKepegawaian');
            const statusSelect = document.getElementById('filterStatusKepegawaian');
            const exportBtn = document.getElementById('btnExportKepegawaian');
            const tbody = document.getElementById('tbodyKepegawaianAdmin');
            const adminBukti = document.getElementById('admin_bukti');
            const adminBuktiBox = document.getElementById('adminBuktiContainer');
            const adminErrBukti = document.getElementById('admin_err_bukti');
            const adminErrBuktiText = document.getElementById('admin_err_bukti_text');
            const adminExistingInfo = document.getElementById('adminExistingBuktiInfo');

            function updateExportLink() {
                const params = new URLSearchParams();
                if (searchInput.value.trim() !== '') params.set('keyword', searchInput.value.trim());
                if (statusSelect.value !== 'semua') params.set('status', statusSelect.value);
                const qs = params.toString();
                exportBtn.href = qs ? (exportBaseUrl + '?' + qs) : exportBaseUrl;
            }

            const adminTglBulan = document.getElementById('admin_tgl_lahir_bulan');
            const adminTglHari = document.getElementById('admin_tgl_lahir_hari');
            const adminTglTahun = document.getElementById('admin_tgl_lahir_tahun');
            const adminTglHidden = document.getElementById('admin_tanggal_lahir');

            function syncAdminBirthDate() {
                const m = adminTglBulan.value;
                const y = adminTglTahun.value;

                if (m) {
                    const yearNum = y ? parseInt(y, 10) : 2000;
                    const maxDays = new Date(yearNum, parseInt(m, 10), 0).getDate();
                    Array.from(adminTglHari.options).forEach(function(opt) {
                        if (!opt.value) return;
                        const dNum = parseInt(opt.value, 10);
                        opt.disabled = dNum > maxDays;
                        opt.hidden = dNum > maxDays;
                    });
                    if (adminTglHari.value && parseInt(adminTglHari.value, 10) > maxDays) {
                        adminTglHari.value = '';
                    }
                } else {
                    Array.from(adminTglHari.options).forEach(function(opt) {
                        opt.disabled = false;
                        opt.hidden = false;
                    });
                }

                const d = adminTglHari.value;
                adminTglHidden.value = (y && m && d) ? (y + '-' + m + '-' + d) : '';
            }

            function setAdminBirthDateValue(dateStr) {
                const match = String(dateStr || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (match) {
                    adminTglTahun.value = match[1];
                    adminTglBulan.value = match[2];
                    syncAdminBirthDate();
                    adminTglHari.value = match[3];
                    syncAdminBirthDate();
                } else {
                    adminTglBulan.value = '';
                    adminTglHari.value = '';
                    adminTglTahun.value = '';
                    syncAdminBirthDate();
                }
            }

            const adminTmtBulan = document.getElementById('admin_jfa_tmt_bulan');
            const adminTmtHari = document.getElementById('admin_jfa_tmt_hari');
            const adminTmtTahun = document.getElementById('admin_jfa_tmt_tahun');
            const adminTmtHidden = document.getElementById('admin_jfa_tmt');

            function syncAdminDateDropdowns(bulanEl, hariEl, tahunEl, hiddenEl) {
                const m = bulanEl.value;
                const y = tahunEl.value;

                if (m) {
                    const yearNum = y ? parseInt(y, 10) : 2000;
                    const maxDays = new Date(yearNum, parseInt(m, 10), 0).getDate();
                    Array.from(hariEl.options).forEach(function(opt) {
                        if (!opt.value) return;
                        const dNum = parseInt(opt.value, 10);
                        opt.disabled = dNum > maxDays;
                        opt.hidden = dNum > maxDays;
                    });
                    if (hariEl.value && parseInt(hariEl.value, 10) > maxDays) {
                        hariEl.value = '';
                    }
                } else {
                    Array.from(hariEl.options).forEach(function(opt) {
                        opt.disabled = false;
                        opt.hidden = false;
                    });
                }

                const d = hariEl.value;
                hiddenEl.value = (y && m && d) ? (y + '-' + m + '-' + d) : '';
            }

            function syncAdminTmtDate() {
                syncAdminDateDropdowns(adminTmtBulan, adminTmtHari, adminTmtTahun, adminTmtHidden);
            }

            function setAdminTmtDateValue(dateStr) {
                const match = String(dateStr || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (match) {
                    adminTmtTahun.value = match[1];
                    adminTmtBulan.value = match[2];
                    syncAdminTmtDate();
                    adminTmtHari.value = match[3];
                    syncAdminTmtDate();
                } else {
                    adminTmtBulan.value = '';
                    adminTmtHari.value = '';
                    adminTmtTahun.value = '';
                    syncAdminTmtDate();
                }
            }

            [adminTglBulan, adminTglHari, adminTglTahun].forEach(function(sel) {
                sel.addEventListener('change', function() {
                    syncAdminBirthDate();
                    if (adminTglHidden.value) setAdminFieldError('tanggal_lahir', '');
                });
            });

            [adminTmtBulan, adminTmtHari, adminTmtTahun].forEach(function(sel) {
                sel.addEventListener('change', function() {
                    syncAdminTmtDate();
                    if (adminTmtHidden.value) setAdminFieldError('jfa_tmt', '');
                });
            });

            function clearAdminErrors() {
                ['tempat_lahir', 'tanggal_lahir', 'alamat_rumah', 'nik', 'no_telepon', 'nomor_serdos', 'jfa_jabatan', 'jfa_tmt'].forEach(function(key) {
                    setAdminFieldError(key, '');
                });
                setAdminBuktiError('');
            }

            function setAdminFieldError(key, msg) {
                const input = document.getElementById('admin_' + key);
                const err = document.getElementById('admin_err_' + key);
                if (!err) return;
                const targets = key === 'tanggal_lahir'
                    ? [adminTglBulan, adminTglHari, adminTglTahun]
                    : (key === 'jfa_tmt'
                        ? [adminTmtBulan, adminTmtHari, adminTmtTahun]
                        : (input ? [input] : []));
                if (msg) {
                    targets.forEach(function(el) { el.style.borderColor = '#dc2626'; });
                    err.textContent = msg;
                    err.style.display = 'block';
                } else {
                    targets.forEach(function(el) { el.style.borderColor = '#94a3b8'; });
                    err.textContent = '';
                    err.style.display = 'none';
                }
            }

            function setAdminBuktiError(msg) {
                if (msg) {
                    adminErrBuktiText.textContent = msg;
                    adminErrBukti.style.display = 'flex';
                    adminBukti.style.borderColor = '#dc2626';
                    adminBuktiBox.style.borderColor = '#fca5a5';
                } else {
                    adminErrBuktiText.textContent = '';
                    adminErrBukti.style.display = 'none';
                    adminBukti.style.borderColor = '#94a3b8';
                    adminBuktiBox.style.borderColor = '#cbd5e1';
                }
            }

            function validateAdminBukti() {
                const hasExisting = adminBukti.getAttribute('data-has-existing') === '1';
                const files = adminBukti.files;
                if (!files || files.length === 0) {
                    if (!hasExisting) {
                        setAdminBuktiError('Bukti dokumen wajib diunggah (format PDF, Word, atau Excel) sebelum menyimpan data.');
                        return false;
                    }
                    setAdminBuktiError('');
                    return true;
                }
                const file = files[0];
                const parts = file.name.split('.');
                const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
                if (!allowedExt.includes(ext)) {
                    setAdminBuktiError('Format file tidak didukung. Gunakan file PDF (.pdf), Word (.doc, .docx), atau Excel (.xls, .xlsx).');
                    return false;
                }
                if (file.size > maxBytes) {
                    setAdminBuktiError('Ukuran file maksimal 10 MB.');
                    return false;
                }
                setAdminBuktiError('');
                return true;
            }

            adminBukti.addEventListener('change', validateAdminBukti);

            const adminNik = document.getElementById('admin_nik');
            adminNik.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '').slice(0, 16);
            });

            const DRAFT_PREFIX = 'kepegawaian_admin_draft_';
            const inMemoryDraftFiles = {};
            const lastServerDataByDosen = {};
            const adminDraftBanner = document.getElementById('adminDraftBanner');
            const btnDiscardAdminDraft = document.getElementById('btnDiscardAdminDraft');

            function getCurrentAdminFormValues() {
                syncAdminBirthDate();
                syncAdminTmtDate();
                return {
                    no_telepon: document.getElementById('admin_no_telepon').value || '',
                    tempat_lahir: document.getElementById('admin_tempat_lahir').value || '',
                    tanggal_lahir: adminTglHidden.value || '',
                    tgl_bulan: adminTglBulan.value || '',
                    tgl_hari: adminTglHari.value || '',
                    tgl_tahun: adminTglTahun.value || '',
                    nik: document.getElementById('admin_nik').value || '',
                    nomor_serdos: document.getElementById('admin_nomor_serdos').value || '',
                    jfa_jabatan: document.getElementById('admin_jfa_jabatan').value || '',
                    jfa_tmt: adminTmtHidden.value || '',
                    tmt_bulan: adminTmtBulan.value || '',
                    tmt_hari: adminTmtHari.value || '',
                    tmt_tahun: adminTmtTahun.value || '',
                    alamat_rumah: document.getElementById('admin_alamat_rumah').value || '',
                    keterangan: document.getElementById('admin_keterangan').value || '',
                };
            }

            function isDraftDifferentFromServer(dosenId, draftVals, hasDraftFile) {
                if (hasDraftFile) return true;
                const srv = lastServerDataByDosen[dosenId];
                if (!srv) return true;

                const srvMatch = String(srv.tanggal_lahir || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
                const srvTahun = srvMatch ? srvMatch[1] : '';
                const srvBulan = srvMatch ? srvMatch[2] : '';
                const srvHari = srvMatch ? srvMatch[3] : '';

                const tmtMatch = String(srv.jfa_tmt || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
                const srvTmtTahun = tmtMatch ? tmtMatch[1] : '';
                const srvTmtBulan = tmtMatch ? tmtMatch[2] : '';
                const srvTmtHari = tmtMatch ? tmtMatch[3] : '';

                return (draftVals.no_telepon !== (srv.no_telepon || ''))
                    || (draftVals.tempat_lahir !== (srv.tempat_lahir || ''))
                    || (draftVals.tgl_tahun !== srvTahun)
                    || (draftVals.tgl_bulan !== srvBulan)
                    || (draftVals.tgl_hari !== srvHari)
                    || (draftVals.nik !== (srv.nik || ''))
                    || (draftVals.nomor_serdos !== (srv.nomor_serdos || ''))
                    || (draftVals.jfa_jabatan !== (srv.jfa_jabatan || ''))
                    || (draftVals.tmt_tahun !== srvTmtTahun)
                    || (draftVals.tmt_bulan !== srvTmtBulan)
                    || (draftVals.tmt_hari !== srvTmtHari)
                    || (draftVals.alamat_rumah !== (srv.alamat_rumah || ''))
                    || (draftVals.keterangan !== (srv.keterangan || ''));
            }

            function saveDraftForCurrentDosen() {
                const dosenId = document.getElementById('admin_dosen_id').value;
                if (!dosenId) return;

                const vals = getCurrentAdminFormValues();
                const selectedFile = (adminBukti.files && adminBukti.files.length > 0) ? adminBukti.files[0] : null;
                if (selectedFile) {
                    inMemoryDraftFiles[dosenId] = selectedFile;
                }

                const hasFile = Boolean(inMemoryDraftFiles[dosenId]);
                if (!isDraftDifferentFromServer(dosenId, vals, hasFile)) {
                    clearDraftForDosen(dosenId);
                    return;
                }

                try {
                    sessionStorage.setItem(DRAFT_PREFIX + dosenId, JSON.stringify(vals));
                } catch (e) { /* abaikan jika storage penuh/diblokir */ }
            }

            function loadDraftForDosen(dosenId) {
                let textDraft = null;
                try {
                    const raw = sessionStorage.getItem(DRAFT_PREFIX + dosenId);
                    if (raw) textDraft = JSON.parse(raw);
                } catch (e) {
                    textDraft = null;
                }
                const fileDraft = inMemoryDraftFiles[dosenId] || null;
                if (!textDraft && !fileDraft) return null;
                return { values: textDraft, file: fileDraft };
            }

            function clearDraftForDosen(dosenId) {
                if (!dosenId) return;
                delete inMemoryDraftFiles[dosenId];
                try {
                    sessionStorage.removeItem(DRAFT_PREFIX + dosenId);
                } catch (e) { /* abaikan */ }
            }

            function applyServerDataToForm(data) {
                document.getElementById('admin_dosen_id').value = data.dosen_id;
                document.getElementById('admin_nama_dosen').value = data.nama_dosen || '';
                document.getElementById('modalNamaDosenSubtitle').textContent = data.nama_dosen || '';
                document.getElementById('admin_no_telepon').value = data.no_telepon || '';
                document.getElementById('admin_tempat_lahir').value = data.tempat_lahir || '';
                setAdminBirthDateValue(data.tanggal_lahir || '');
                document.getElementById('admin_nik').value = data.nik || '';
                document.getElementById('admin_nomor_serdos').value = data.nomor_serdos || '';
                document.getElementById('admin_jfa_jabatan').value = data.jfa_jabatan || '';
                setAdminTmtDateValue(data.jfa_tmt || '');
                document.getElementById('admin_alamat_rumah').value = data.alamat_rumah || '';
                document.getElementById('admin_keterangan').value = data.keterangan || '';
                adminBukti.value = '';

                if (data.has_bukti) {
                    adminBukti.setAttribute('data-has-existing', '1');
                    adminExistingInfo.textContent = 'File bukti tersimpan: ' + data.bukti_nama_asli + (data.bukti_size_display ? ' (' + data.bukti_size_display + ')' : '');
                    adminExistingInfo.style.display = 'block';
                } else {
                    adminBukti.setAttribute('data-has-existing', '0');
                    adminExistingInfo.textContent = '';
                    adminExistingInfo.style.display = 'none';
                }
            }

            // Simpan draft otomatis setiap kali admin mengetik / memilih dropdown / memilih file
            form.addEventListener('input', saveDraftForCurrentDosen);
            form.addEventListener('change', saveDraftForCurrentDosen);

            btnDiscardAdminDraft.addEventListener('click', function() {
                const dosenId = document.getElementById('admin_dosen_id').value;
                clearDraftForDosen(dosenId);
                if (lastServerDataByDosen[dosenId]) {
                    applyServerDataToForm(lastServerDataByDosen[dosenId]);
                }
                clearAdminErrors();
                adminDraftBanner.style.display = 'none';
            });

            function closeModal(preserveDraft) {
                const dosenId = document.getElementById('admin_dosen_id').value;
                if (preserveDraft) {
                    saveDraftForCurrentDosen();
                } else {
                    clearDraftForDosen(dosenId);
                }
                modal.style.display = 'none';
                form.reset();
                setAdminBirthDateValue('');
                setAdminTmtDateValue('');
                adminDraftBanner.style.display = 'none';
                clearAdminErrors();
            }

            // Klik tombol X atau klik di luar card: simpan sesi/isian sementara agar tidak hilang
            document.getElementById('btnCloseModalKepegawaian').addEventListener('click', function() {
                closeModal(true);
            });
            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeModal(true);
            });

            // Klik tombol Batal: batalkan perubahan & bersihkan draft dosen ini
            document.getElementById('btnCancelModalKepegawaian').addEventListener('click', function() {
                closeModal(false);
            });

            function openEditModal(dosenId) {
                clearAdminErrors();
                adminBukti.value = '';
                adminDraftBanner.style.display = 'none';
                fetch(showBaseUrl + '/' + encodeURIComponent(dosenId), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(function(res) {
                    if (!res.ok) throw new Error('Gagal memuat data dosen.');
                    return res.json();
                })
                .then(function(data) {
                    lastServerDataByDosen[String(data.dosen_id)] = data;
                    applyServerDataToForm(data);

                    // Pulihkan draft sesi jika admin sebelumnya sempat mengisi lalu tidak sengaja menutup modal
                    const draft = loadDraftForDosen(String(data.dosen_id));
                    if (draft) {
                        if (draft.values) {
                            const v = draft.values;
                            document.getElementById('admin_no_telepon').value = v.no_telepon ?? '';
                            document.getElementById('admin_tempat_lahir').value = v.tempat_lahir ?? '';
                            adminTglTahun.value = v.tgl_tahun ?? '';
                            adminTglBulan.value = v.tgl_bulan ?? '';
                            syncAdminBirthDate();
                            adminTglHari.value = v.tgl_hari ?? '';
                            syncAdminBirthDate();
                            document.getElementById('admin_nik').value = v.nik ?? '';
                            document.getElementById('admin_nomor_serdos').value = v.nomor_serdos ?? '';
                            document.getElementById('admin_jfa_jabatan').value = v.jfa_jabatan ?? '';
                            adminTmtTahun.value = v.tmt_tahun ?? '';
                            adminTmtBulan.value = v.tmt_bulan ?? '';
                            syncAdminTmtDate();
                            adminTmtHari.value = v.tmt_hari ?? '';
                            syncAdminTmtDate();
                            document.getElementById('admin_alamat_rumah').value = v.alamat_rumah ?? '';
                            document.getElementById('admin_keterangan').value = v.keterangan ?? '';
                        }
                        if (draft.file && typeof DataTransfer !== 'undefined') {
                            try {
                                const dt = new DataTransfer();
                                dt.items.add(draft.file);
                                adminBukti.files = dt.files;
                            } catch (e) { /* fallback jika browser tidak izinkan assign FileList */ }
                        }
                        adminDraftBanner.style.display = 'flex';
                    }

                    modal.style.display = 'flex';
                })
                .catch(function(err) {
                    alert(err.message || 'Gagal memuat data kepegawaian.');
                });
            }

            tbody.addEventListener('click', function(e) {
                const btn = e.target.closest('.btn-edit-kepegawaian');
                if (btn) {
                    openEditModal(btn.getAttribute('data-dosen-id'));
                }
            });

            function renderTable(rows) {
                tbody.innerHTML = '';
                if (!rows || rows.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 11;
                    td.style.cssText = 'padding: 24px; text-align: center; color: #64748b;';
                    td.textContent = 'Tidak ada data kepegawaian yang sesuai dengan pencarian.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }

                rows.forEach(function(item, idx) {
                    const tr = document.createElement('tr');
                    tr.style.backgroundColor = '#ffffff';

                    function addCell(text, style) {
                        const td = document.createElement('td');
                        td.style.cssText = 'padding: 12px 12px; border: 1px solid #e2e8f0;' + (style || '');
                        td.textContent = text || '-';
                        tr.appendChild(td);
                    }

                    addCell(String(idx + 1), 'text-align: center; padding: 12px 10px;');
                    addCell(item.nama_dosen, 'font-weight: 600; color: #0f172a;');
                    addCell(item.tempat_tanggal_lahir_display);
                    addCell(item.alamat_rumah || '-', 'white-space: pre-line;');
                    addCell(item.nik || '-', 'font-family: monospace; font-size: 13px;');
                    addCell(item.no_telepon || '-');
                    addCell(item.nomor_serdos || '-');
                    addCell(item.jfa_jabatan || '-');
                    addCell(item.jfa_tmt_display, 'text-align: center;');

                    const tdKet = document.createElement('td');
                    tdKet.style.cssText = 'padding: 12px 12px; border: 1px solid #e2e8f0;';
                    if (item.has_bukti && item.bukti_download_url) {
                        const wrap = document.createElement('div');
                        wrap.style.cssText = 'display: flex; flex-direction: column; gap: 4px;';

                        const link = document.createElement('a');
                        link.href = item.bukti_download_url;
                        link.style.cssText = 'display: inline-flex; align-items: center; gap: 5px; padding: 5px 9px; border-radius: 7px; background-color: #e0f4f5; color: #006A71; font-size: 12px; font-weight: 600; text-decoration: none; border: 1px solid #9ACBD0; word-break: break-all;';
                        link.textContent = item.bukti_nama_asli || 'Unduh Bukti';
                        wrap.appendChild(link);

                        if (item.keterangan) {
                            const note = document.createElement('span');
                            note.style.cssText = 'font-size: 12px; color: #475569;';
                            note.textContent = item.keterangan;
                            wrap.appendChild(note);
                        }
                        tdKet.appendChild(wrap);
                    } else {
                        const emptySpan = document.createElement('span');
                        emptySpan.style.cssText = 'font-size: 12px; color: #94a3b8;';
                        emptySpan.textContent = 'Belum ada bukti';
                        tdKet.appendChild(emptySpan);
                    }
                    tr.appendChild(tdKet);

                    const tdAksi = document.createElement('td');
                    tdAksi.style.cssText = 'padding: 12px 10px; border: 1px solid #e2e8f0; text-align: center;';
                    const editBtn = document.createElement('button');
                    editBtn.type = 'button';
                    editBtn.className = 'btn-edit-kepegawaian';
                    editBtn.setAttribute('data-dosen-id', item.dosen_id);
                    editBtn.style.cssText = 'display: inline-flex; align-items: center; gap: 5px; padding: 7px 12px; border-radius: 8px; background-color: #48A6A7; color: #ffffff; font-size: 12px; font-weight: 600; border: none; cursor: pointer;';
                    editBtn.textContent = 'Edit';
                    tdAksi.appendChild(editBtn);
                    tr.appendChild(tdAksi);

                    tbody.appendChild(tr);
                });
            }

            let searchTimer = null;
            function fetchRows() {
                updateExportLink();
                const params = new URLSearchParams({
                    keyword: searchInput.value.trim(),
                    status: statusSelect.value,
                });
                fetch(searchUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(function(res) { return res.json(); })
                .then(function(rows) { renderTable(rows); })
                .catch(function() { /* silent fallback */ });
            }

            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(fetchRows, 250);
            });

            statusSelect.addEventListener('change', fetchRows);

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                clearAdminErrors();
                syncAdminBirthDate();
                syncAdminTmtDate();

                let valid = true;

                // Hanya file bukti yang wajib; field lain opsional tetapi divalidasi formatnya jika diisi
                const tglFilledCount = [adminTglBulan, adminTglHari, adminTglTahun].filter(function(el) { return el.value !== ''; }).length;
                if (tglFilledCount > 0 && tglFilledCount < 3) {
                    setAdminFieldError('tanggal_lahir', 'Lengkapi Bulan, Tanggal, dan Tahun lahir, atau kosongkan ketiganya.');
                    valid = false;
                }

                const tmtFilledCount = [adminTmtBulan, adminTmtHari, adminTmtTahun].filter(function(el) { return el.value !== ''; }).length;
                if (tmtFilledCount > 0 && tmtFilledCount < 3) {
                    setAdminFieldError('jfa_tmt', 'Lengkapi Bulan, Tanggal, dan Tahun TMT, atau kosongkan ketiganya.');
                    valid = false;
                }

                const nikVal = String(adminNik.value || '').trim();
                if (nikVal !== '' && !/^\d{16}$/.test(nikVal)) {
                    setAdminFieldError('nik', 'NIK (KTP) harus terdiri dari tepat 16 digit angka.');
                    valid = false;
                }

                const hpVal = String(document.getElementById('admin_no_telepon').value || '').trim();
                if (hpVal !== '' && !/^[0-9+\-\s()]{8,25}$/.test(hpVal)) {
                    setAdminFieldError('no_telepon', 'Format No Handphone tidak valid (gunakan 8–25 digit angka).');
                    valid = false;
                }

                if (!validateAdminBukti()) {
                    valid = false;
                }

                if (!valid) return;

                const dosenId = document.getElementById('admin_dosen_id').value;
                const formData = new FormData(form);
                const submitBtn = document.getElementById('btnSubmitAdminKepegawaian');
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyimpan...';

                fetch(showBaseUrl + '/' + encodeURIComponent(dosenId), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                })
                .then(async function(res) {
                    const payload = await res.json().catch(function() { return {}; });
                    if (!res.ok) {
                        if (res.status === 422 && payload.errors) {
                            Object.keys(payload.errors).forEach(function(field) {
                                const msg = payload.errors[field][0] || 'Input tidak valid.';
                                if (field === 'bukti') {
                                    setAdminBuktiError(msg);
                                } else {
                                    setAdminFieldError(field, msg);
                                }
                            });
                            return;
                        }
                        throw new Error(payload.message || 'Gagal menyimpan data kepegawaian.');
                    }

                    clearDraftForDosen(dosenId);
                    closeModal(false);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Berhasil',
                            text: payload.message || 'Data kepegawaian berhasil disimpan.',
                            icon: 'success',
                            confirmButtonColor: '#006A71',
                        }).then(function() {
                            window.location.reload();
                        });
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function(err) {
                    alert(err.message || 'Terjadi kesalahan saat menyimpan.');
                })
                .finally(function() {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Simpan Perubahan';
                });
            });
        })();
    </script>
</body>
</html>
