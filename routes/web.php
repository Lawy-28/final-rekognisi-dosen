<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HkiController;
use App\Http\Controllers\AccountModeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SuperAdmin\BackgroundColorController as SuperAdminBackgroundColorController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\SidebarMenuController as SuperAdminSidebarMenuController;
use App\Http\Controllers\SuperAdmin\UiSettingController as SuperAdminUiSettingController;
use App\Http\Controllers\SuperAdmin\FormBuilderController as SuperAdminFormBuilderController;
use App\Http\Controllers\SuperAdmin\PanduanController as SuperAdminPanduanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\DataKepegawaianController;
use App\Http\Controllers\DynamicRekognisiController;
use App\Http\Controllers\FeedbackReportController;
use App\Http\Controllers\InteractiveTutorialController;
use App\Http\Controllers\KolaboratorClaimController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfileAvatarController;
use App\Http\Controllers\VisiMisiController;
use App\Http\Controllers\PublikasiController;
use App\Http\Controllers\RekognisiController;
use App\Http\Controllers\RekognisiLainnyaController;
use App\Http\Controllers\VisitingLectureController;
use App\Http\Controllers\PenghargaanController;
use App\Http\Controllers\SertifikasiController;
use App\Http\Controllers\AnggotaProfesiController;
use App\Http\Controllers\PenelitianController;
use App\Http\Controllers\PengabdianController;
use App\Http\Controllers\SumberDayaController;
use App\Http\Controllers\SuratTugasController;
use App\Http\Controllers\LandingPageController;

// Route::get('/', function () {
//     return view('landing-page.home');
// });

// Route::get('/daftar-rekognisi', function () {
//     return view('landing-page.rekognisi');
// });

// Route::get('/publikasi', function () {
//     return view('landing-page.publikasi');
// });

// Route::get('/hki', function () {
//     return view('landing-page.hki');
// });

// Route::get('/pengabdian', function () {
//     return view('landing-page.pengabdian');
// });

// Route::get('/penelitian', function () {
//     return view('landing-page.penelitian');
// });

Route::controller(LandingPageController::class)->group(function () {
    Route::get('/', 'viewPageLandingPage')->name('landing.page');

    Route::get('/daftar-rekognisi', 'viewPageRekognisi')->name('daftar.rekognisi');
    Route::get('/detail-file-rekognisi/{rekognisi_id}', 'detailFileRekognisi')->name('detail.file.rekognisi');
    Route::get('/search-daftar-rekognisi', 'searchRekognisi')->name('search.daftar.rekognisi');

    Route::get('/publikasi', 'viewPagePublikasi')->name('publikasi');
    Route::get('/detail-file-publikasi/{publikasi_id}', 'detailFilePublikasi')->name('detail.file.publikasi');
    Route::get('/search-daftar-publikasi', 'searchPublikasi')->name('search.daftar.publikasi');


    Route::get('/hki', 'viewPageHki')->name('hki');
    Route::get('/detail-file-hki/{hki_id}', 'detailFileHki')->name('detail.file.hki');
    Route::get('/search-daftar-hki', 'searchHki')->name('search.daftar.hki');


    Route::get('/pengabdian', 'viewPagePengabdian')->name('pengabdian');
    Route::get('/detail-file-pengabdian/{pengabdian_id}', 'detailFilePengabdian')->name('detail.file.pengabdian');
    Route::get('/search-daftar-pengabdian', 'searchPengabdian')->name('search.daftar.pengabdian');

    Route::get('/penelitian', 'viewPagePenelitian')->name('penelitian');
    Route::get('/detail-file-penelitian/{penelitian_id}', 'detailFilePenelitian')->name('detail.file.penelitian');
    Route::get('/search-daftar-penelitian', 'searchPenelitian')->name('search.daftar.penelitian');

    Route::get('/daftar-penghargaan', 'viewPagePenghargaan')->name('daftar.penghargaan');
    Route::get('/detail-file-penghargaan/{penghargaan_id}', 'detailFilePenghargaan')->name('detail.file.penghargaan.landing');
    Route::get('/search-daftar-penghargaan', 'searchPenghargaan')->name('search.daftar.penghargaan');

    Route::get('/daftar-sertifikasi', 'viewPageSertifikasi')->name('daftar.sertifikasi');
    Route::get('/detail-file-sertifikasi/{sertifikasi_id}', 'detailFileSertifikasi')->name('detail.file.sertifikasi.landing');
    Route::get('/search-daftar-sertifikasi', 'searchSertifikasi')->name('search.daftar.sertifikasi');

    Route::get('/daftar-visiting-lecture', 'viewPageVisitingLecture')->name('daftar.visiting-lecture');
    Route::get('/detail-file-visiting-lecture/{visiting_lecture_id}', 'detailFileVisitingLecture')->name('detail.file.visiting-lecture.landing');
    Route::get('/search-daftar-visiting-lecture', 'searchVisitingLecture')->name('search.daftar.visiting-lecture');

    Route::get('/daftar-anggota-profesi', 'viewPageAnggotaProfesi')->name('daftar.anggota-profesi');
    Route::get('/detail-file-anggota-profesi/{anggota_profesi_id}', 'detailFileAnggotaProfesi')->name('detail.file.anggota-profesi.landing');
    Route::get('/search-daftar-anggota-profesi', 'searchAnggotaProfesi')->name('search.daftar.anggota-profesi');

    Route::get('/daftar-rekognisi-lainnya', 'viewPageRekognisiLainnya')->name('daftar.rekognisi-lainnya');
    Route::get('/detail-file-rekognisi-lainnya/{rekognisi_lainnya_id}', 'detailFileRekognisiLainnya')->name('detail.file.rekognisi-lainnya.landing');
    Route::get('/search-daftar-rekognisi-lainnya', 'searchRekognisiLainnya')->name('search.daftar.rekognisi-lainnya');

});



Route::controller(AuthController::class)->group(function () {
    Route::get('login', 'viewLogin')->name('login');
    Route::post('login-check', 'loginCheck')->name('login.check');
    Route::get('session-status', 'sessionStatus')->name('session.status');
});


Route::middleware(['auth'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('account/switch-mode', [AccountModeController::class, 'switchMode'])->name('account.switch-mode');
    Route::post('interactive-tutorial/status', [InteractiveTutorialController::class, 'updateStatus'])
        ->name('interactive-tutorial.status');
    Route::get('/profile', function () {
        if (!in_array(Auth::user()->role, ['dosen', 'penanggung_jawab', 'tendik'], true)) {
            return redirect()->route('home');
        }
        $title = 'Profil Dosen';
        $description = 'Pantau dan kelola data profil Anda secara efisien';
        return view('profile.profile', compact('title', 'description'));
    })->name('profile');

    Route::controller(ProfileAvatarController::class)
        ->prefix('profile/avatars')
        ->name('profile.avatars.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/upload', 'upload')->name('upload');
            Route::post('/{avatarId}/select', 'select')->whereNumber('avatarId')->name('select');
        });
});

// Route khusus mode Super Admin (terisolasi dari operasional Admin)
Route::prefix('super-admin')
    ->name('super-admin.')
    ->middleware(['auth', 'role:admin', 'mode:super_admin'])
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        // Phase 2: Manajemen Sidebar Dinamis
        Route::get('/sidebar-menus', [SuperAdminSidebarMenuController::class, 'index'])->name('sidebar-menus.index');
        Route::post('/sidebar-menus', [SuperAdminSidebarMenuController::class, 'store'])->name('sidebar-menus.store');
        Route::put('/sidebar-menus/{sidebarMenu}', [SuperAdminSidebarMenuController::class, 'update'])->name('sidebar-menus.update');
        Route::patch('/sidebar-menus/{sidebarMenu}/toggle', [SuperAdminSidebarMenuController::class, 'toggleVisibility'])->name('sidebar-menus.toggle');
        Route::patch('/sidebar-menus/reorder', [SuperAdminSidebarMenuController::class, 'reorder'])->name('sidebar-menus.reorder');
        Route::delete('/sidebar-menus/{sidebarMenu}', [SuperAdminSidebarMenuController::class, 'destroy'])->name('sidebar-menus.destroy');

        // Phase 3: Konfigurasi UI & Fitur
        Route::get('/ui-settings', [SuperAdminUiSettingController::class, 'index'])->name('ui-settings.index');
        Route::put('/ui-settings', [SuperAdminUiSettingController::class, 'update'])->name('ui-settings.update');
        Route::post('/ui-settings/reset', [SuperAdminUiSettingController::class, 'resetDefaults'])->name('ui-settings.reset');

        // Warna Background Halaman (Khusus latar belakang halaman, tidak mengubah sidebar & box)
        Route::get('/background-color', [SuperAdminBackgroundColorController::class, 'index'])->name('background-color.index');
        Route::put('/background-color', [SuperAdminBackgroundColorController::class, 'update'])->name('background-color.update');
        Route::post('/background-color/reset', [SuperAdminBackgroundColorController::class, 'reset'])->name('background-color.reset');

        // Phase 4A & 4B: Dynamic Form Builder (Seluruh 10 Kategori Rekognisi)
        Route::get('/form-builder/publikasi', [SuperAdminFormBuilderController::class, 'index'])->defaults('category', 'publikasi')->name('form-builder.publikasi');
        Route::post('/form-builder/publikasi/sections', [SuperAdminFormBuilderController::class, 'storeSection'])->defaults('category', 'publikasi')->name('form-builder.publikasi.sections.store');
        Route::put('/form-builder/publikasi/sections/{formSection}', [SuperAdminFormBuilderController::class, 'updateSection'])->defaults('category', 'publikasi')->name('form-builder.publikasi.sections.update');
        Route::post('/form-builder/publikasi/fields', [SuperAdminFormBuilderController::class, 'storeField'])->defaults('category', 'publikasi')->name('form-builder.publikasi.fields.store');
        Route::put('/form-builder/publikasi/fields/{formField}', [SuperAdminFormBuilderController::class, 'updateField'])->defaults('category', 'publikasi')->name('form-builder.publikasi.fields.update');
        Route::patch('/form-builder/publikasi/fields/{formField}/toggle', [SuperAdminFormBuilderController::class, 'toggleField'])->defaults('category', 'publikasi')->name('form-builder.publikasi.fields.toggle');
        Route::patch('/form-builder/publikasi/fields/reorder', [SuperAdminFormBuilderController::class, 'reorderFields'])->defaults('category', 'publikasi')->name('form-builder.publikasi.fields.reorder');
        Route::delete('/form-builder/publikasi/fields/{formField}', [SuperAdminFormBuilderController::class, 'archiveField'])->defaults('category', 'publikasi')->name('form-builder.publikasi.fields.archive');
        Route::post('/form-builder/publikasi/fields/{id}/restore', [SuperAdminFormBuilderController::class, 'restoreField'])->defaults('category', 'publikasi')->name('form-builder.publikasi.fields.restore');

        // Tahap 2: Manajemen Jenis Rekognisi Dinamis Super Admin (wajib sebelum wildcard {category?})
        Route::get('/form-builder/categories', [SuperAdminFormBuilderController::class, 'categoriesIndex'])->name('form-builder.categories.index');
        Route::post('/form-builder/categories', [SuperAdminFormBuilderController::class, 'storeCategory'])->name('form-builder.categories.store');
        Route::put('/form-builder/categories/{formDefinition}', [SuperAdminFormBuilderController::class, 'updateCategory'])->name('form-builder.categories.update');
        Route::patch('/form-builder/categories/{formDefinition}/archive', [SuperAdminFormBuilderController::class, 'archiveCategory'])->name('form-builder.categories.archive');
        Route::patch('/form-builder/categories/{formDefinition}/reactivate', [SuperAdminFormBuilderController::class, 'reactivateCategory'])->name('form-builder.categories.reactivate');
        Route::patch('/form-builder/categories/reorder', [SuperAdminFormBuilderController::class, 'reorderCategories'])->name('form-builder.categories.reorder');

        Route::get('/form-builder/{category?}', [SuperAdminFormBuilderController::class, 'index'])->name('form-builder.category');
        Route::post('/form-builder/{category}/sections', [SuperAdminFormBuilderController::class, 'storeSection'])->name('form-builder.sections.store');
        Route::put('/form-builder/{category}/sections/{formSection}', [SuperAdminFormBuilderController::class, 'updateSection'])->name('form-builder.sections.update');
        Route::patch('/form-builder/{category}/sections/reorder', [SuperAdminFormBuilderController::class, 'reorderSections'])->name('form-builder.sections.reorder');
        Route::post('/form-builder/{category}/fields', [SuperAdminFormBuilderController::class, 'storeField'])->name('form-builder.fields.store');
        Route::put('/form-builder/{category}/fields/{formField}', [SuperAdminFormBuilderController::class, 'updateField'])->name('form-builder.fields.update');
        Route::patch('/form-builder/{category}/fields/{formField}/toggle', [SuperAdminFormBuilderController::class, 'toggleField'])->name('form-builder.fields.toggle');
        Route::patch('/form-builder/{category}/fields/reorder', [SuperAdminFormBuilderController::class, 'reorderFields'])->name('form-builder.fields.reorder');
        Route::delete('/form-builder/{category}/fields/{formField}', [SuperAdminFormBuilderController::class, 'archiveField'])->name('form-builder.fields.archive');
        Route::post('/form-builder/{category}/fields/{id}/restore', [SuperAdminFormBuilderController::class, 'restoreField'])->name('form-builder.fields.restore');

        // Panduan Khusus Mode Super Admin & Kelola Buku Panduan Pengguna
        Route::get('/panduan', [SuperAdminPanduanController::class, 'index'])->name('panduan.index');
        Route::post('/panduan/sections', [SuperAdminPanduanController::class, 'storeSection'])->name('panduan.sections.store');
        Route::put('/panduan/sections/{section}', [SuperAdminPanduanController::class, 'updateSection'])->whereNumber('section')->name('panduan.sections.update');
        Route::delete('/panduan/sections/{section}', [SuperAdminPanduanController::class, 'destroySection'])->whereNumber('section')->name('panduan.sections.destroy');
        Route::patch('/panduan/sections/{section}/toggle', [SuperAdminPanduanController::class, 'toggleSection'])->whereNumber('section')->name('panduan.sections.toggle');
        Route::patch('/panduan/sections/{section}/move', [SuperAdminPanduanController::class, 'moveSection'])->whereNumber('section')->name('panduan.sections.move');
        Route::post('/panduan/reset', [SuperAdminPanduanController::class, 'resetDefault'])->name('panduan.reset');
        Route::post('/panduan/document', [SuperAdminPanduanController::class, 'uploadDocument'])->name('panduan.document.upload');
        Route::delete('/panduan/document', [SuperAdminPanduanController::class, 'destroyDocument'])->name('panduan.document.destroy');
        Route::get('/panduan/document/{role}/preview', [SuperAdminPanduanController::class, 'previewDocument'])->name('panduan.document.preview');
        Route::get('/panduan/document/{role}/download', [SuperAdminPanduanController::class, 'downloadDocument'])->name('panduan.document.download');

        // Halaman Daftar & Detail Notifikasi dalam Mode Super Admin
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::get('/notifikasi/{id}', [NotifikasiController::class, 'show'])->whereNumber('id')->name('notifikasi.show');
        Route::post('/notifikasi/{id}/read', [NotifikasiController::class, 'markAsRead'])->whereNumber('id')->name('notifikasi.read');
        Route::post('/notifikasi/read-all', [NotifikasiController::class, 'markAllAsRead'])->name('notifikasi.read-all');
    });

Route::middleware(['auth'])->group(function () {
    Route::controller(HomeController::class)->group(function () {
        Route::get('home', 'viewPageHome')->name('home');
        Route::get('home/export-detail-level', 'exportDetailLevelRekognisi')->name('home.export-detail-level');
    });

    Route::post('kolaborator/claim/{module}/{id}', [KolaboratorClaimController::class, 'respond'])
        ->name('kolaborator.claim.respond');
});
Route::middleware(['auth'])->group(function () {
    Route::controller(DosenController::class)->group(function () {
        Route::get('kelola-dosen', 'viewManageDosen')->name('kelola.dosen');
        Route::get('detail-dosen/{dosen_id}', 'detailDataDosen')->name('detail.dosen');
        Route::post('update-dosen', 'updateDataDosen')->name('update.dosen');
        Route::post('delete-foto-dosen', 'deleteFotoDosen')->name('delete.foto.dosen');
        Route::get('search-dosen', 'searchDataDosen')->name('search.dosen');
        Route::get('download-dosen', 'downloadDataDosen')->name('download.dosen');
        Route::post('read-notifikasi', 'readNotifikasi')->name('read.notifikasi');
        Route::post('read-all-notifikasi', 'readAllNotifikasi')->name('read.all.notifikasi');
    });

    Route::controller(NotifikasiController::class)->group(function () {
        Route::get('notifikasi', 'index')->name('notifikasi.index');
        Route::get('notifikasi/{id}', 'show')->whereNumber('id')->name('notifikasi.show');
        Route::post('notifikasi/{id}/read', 'markAsRead')->whereNumber('id')->name('notifikasi.read');
        Route::post('notifikasi/read-all', 'markAllAsRead')->name('notifikasi.read-all');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(DosenController::class)->group(function () {
        Route::post('add-dosen', 'addDataDosen')->name('add.dosen');
        Route::delete('delete-dosen/{dosen_id}', 'deleteDataDosen')->name('delete.dosen');
    });
});

// Modul Data Kepegawaian Dosen (Self untuk Dosen/PJ/Tendik, Full View & Edit khusus Admin)
Route::middleware(['auth'])->group(function () {
    Route::controller(DataKepegawaianController::class)->group(function () {
        Route::get('kepegawaian', 'index')->name('kepegawaian.index');
        Route::post('kepegawaian/saya', 'updateSelf')->name('kepegawaian.self.update');
        Route::get('kepegawaian/bukti/{dosen}', 'downloadBukti')->name('kepegawaian.bukti.download');
        Route::delete('kepegawaian/bukti/{dosen}', 'deleteBukti')->name('kepegawaian.bukti.delete');
        Route::get('kepegawaian/foto/{dosen}', 'showFoto')->name('kepegawaian.foto.show');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(DataKepegawaianController::class)->group(function () {
        Route::get('kepegawaian/admin/search', 'searchAdmin')->name('kepegawaian.admin.search');
        Route::get('kepegawaian/admin/dosen/{dosen}', 'showAdmin')->name('kepegawaian.admin.show');
        Route::post('kepegawaian/admin/dosen/{dosen}', 'updateAdmin')->name('kepegawaian.admin.update');
        Route::get('kepegawaian/admin/export', 'exportExcel')->name('kepegawaian.admin.export');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::controller(RekognisiController::class)->group(function () {
        Route::get('rekognisi-dosen', 'viewPageRekognisi')->name('rekognisi.dosen');
        Route::get('rekognisi-dosen-hub', 'viewPageRekognisiDosen')->name('rekognisi.dosen.hub');
        Route::get('rekognisi-dosen-index', 'viewPageRekognisiDosen')->name('rekognisi-dosen.index');
        Route::get('detail-rekognisi/{rekognisi_id}', 'detailDataRekognisi')->name('detail.rekognisi');
        Route::post('add-rekognisi', 'addDataRekognisi')->name(name: 'add.rekognisi');
        Route::post('update-rekognisi', 'updateDataRekognisi')->name('update.rekognisi');
        Route::get('search-rekognisi', 'searchDataRekognisi')->name('search.rekognisi');
        Route::get('search-rekognisi-hub', 'searchDataRekognisiHub')->name('search.rekognisi.hub');
        Route::get('download-rekognisi', 'downloadDataRekognisi')->name('download.rekognisi');
        Route::get('download-rekognisi-hub', 'downloadDataRekognisiDosen')->name('download.rekognisi.hub');
        Route::delete('delete-rekognisi/{rekognisi_id}', 'deleteDataRekognisi')->name('delete.rekognisi');

        Route::post('upload-file-rekognisi', 'uploadFileRekognisi')->name('upload.file.rekognisi');
        Route::get('download-file-rekognisi/{file_id}', 'downloadFileRekognisi')->name('download.file.rekognisi');
        Route::delete('delete-file-rekognisi/{file_id}', 'deleteFileRekognisi')->name('delete.file.rekognisi');

        Route::post('add-komentar-rekognisi', 'addKomentarRekognisi')->name('add.komentar.rekognisi');
        Route::get('delete-komentar-rekognisi/{komentar_id}', 'deleteKomentarRekognisi')->name('delete.komentar.rekognisi');

        Route::post('add-kolaborasi-rekognisi', 'addKolaborasiRekognisi')->name('add.kolaborasi.rekognisi');
        Route::delete('delete-kolaborasi-rekognisi/{kolaborasi_id}', 'deleteKolaborasiRekognisi')->name('delete.kolaborasi.rekognisi');
    });

    Route::controller(RekognisiLainnyaController::class)->group(function () {
        // Static routes FIRST (before wildcard {id})
        Route::get ('rekognisi-lainnya',                    'index'          )->name('rekognisi-lainnya.index');
        Route::get ('rekognisi-lainnya/search',             'search'         )->name('rekognisi-lainnya.search');
        Route::get ('rekognisi-lainnya/download',           'exportExcel'    )->name('rekognisi-lainnya.export');
        Route::post('rekognisi-lainnya/simpan',             'store'          )->name('rekognisi-lainnya.store');
        // Wildcard routes
        Route::get ('rekognisi-lainnya/{id}',               'show'           )->name('rekognisi-lainnya.show');
        Route::get ('detail-rekognisi-lainnya/{id}',        'show'           )->name('rekognisi-lainnya.detail');
        Route::post('rekognisi-lainnya/{id}/update',        'update'         )->name('rekognisi-lainnya.update');
        Route::post('rekognisi-lainnya/{id}/bukti',         'uploadBukti'    )->name('rekognisi-lainnya.bukti.upload');
        Route::delete('rekognisi-lainnya/{id}/bukti',       'deleteBukti'    )->name('rekognisi-lainnya.bukti.delete');
        Route::delete('rekognisi-lainnya/{id}/hapus',       'destroy'        )->name('rekognisi-lainnya.destroy');
        // Komentar
        Route::post('rekognisi-lainnya/{id}/komentar',      'addKomentar'    )->name('rekognisi-lainnya.komentar.add');
        Route::get ('rekognisi-lainnya/komentar/{kid}/hapus','deleteKomentar' )->name('rekognisi-lainnya.komentar.delete');
        // Kolaborasi
        Route::post('rekognisi-lainnya/{id}/kolaborasi',   'addKolaborasi'  )->name('rekognisi-lainnya.kolaborasi.add');
        Route::get ('rekognisi-lainnya/kolaborasi/{kid}/hapus','deleteKolaborasi')->name('rekognisi-lainnya.kolaborasi.delete');
    });

    Route::controller(VisitingLectureController::class)->group(function () {
        Route::get('visiting-lecture',                     'index'                      )->name('visiting-lecture.index');
        Route::get('visiting-lecture-dosen',               'index'                      )->name('visiting-lecture.dosen');
        Route::get('detail-visiting-lecture/{id}',         'detailDataVisitingLecture'  )->name('detail.visiting-lecture');
        Route::post('add-visiting-lecture',                'addDataVisitingLecture'     )->name('add.visiting-lecture');
        Route::post('update-visiting-lecture',             'updateDataVisitingLecture'  )->name('update.visiting-lecture');
        Route::get('search-visiting-lecture',              'searchDataVisitingLecture'  )->name('search.visiting-lecture');
        Route::get('download-visiting-lecture',            'downloadDataVisitingLecture')->name('download.visiting-lecture');
        Route::get('delete-visiting-lecture/{id}',         'deleteDataVisitingLecture'  )->name('delete.visiting-lecture');

        Route::post('upload-file-visiting-lecture',        'uploadFileVisitingLecture'  )->name('upload.file.visiting-lecture');
        Route::get('download-file-visiting-lecture/{id}',   'downloadFileVisitingLecture')->name('download.file.visiting-lecture');
        Route::delete('delete-file-visiting-lecture/{id}',  'deleteFileVisitingLecture'  )->name('delete.file.visiting-lecture');

        Route::post('add-komentar-visiting-lecture',       'addKomentarVisitingLecture' )->name('add.komentar.visiting-lecture');
        Route::get('delete-komentar-visiting-lecture/{id}','deleteKomentarVisitingLecture')->name('delete.komentar.visiting-lecture');

        Route::post('add-kolaborasi-visiting-lecture',     'addKolaborasiVisitingLecture')->name('add.kolaborasi.visiting-lecture');
        Route::get('delete-kolaborasi-visiting-lecture/{id}','deleteKolaborasiVisitingLecture')->name('delete.kolaborasi.visiting-lecture');
    });

    Route::controller(PenghargaanController::class)->group(function () {
        Route::get('penghargaan',                          'index'                     )->name('penghargaan.index');
        Route::get('penghargaan-dosen',                    'index'                     )->name('penghargaan.dosen');
        Route::get('detail-penghargaan/{id}',              'detailDataPenghargaan'     )->name('detail.penghargaan');
        Route::post('add-penghargaan',                     'addDataPenghargaan'        )->name('add.penghargaan');
        Route::post('update-penghargaan',                  'updateDataPenghargaan'     )->name('update.penghargaan');
        Route::get('search-penghargaan',                   'searchDataPenghargaan'     )->name('search.penghargaan');
        Route::get('download-penghargaan',                 'downloadDataPenghargaan'   )->name('download.penghargaan');
        Route::get('delete-penghargaan/{id}',              'deleteDataPenghargaan'     )->name('delete.penghargaan');

        Route::post('upload-file-penghargaan',             'uploadFilePenghargaan'     )->name('upload.file.penghargaan');
        Route::get('download-file-penghargaan/{id}',       'downloadFilePenghargaan'   )->name('download.file.penghargaan');
        Route::delete('delete-file-penghargaan/{id}',       'deleteFilePenghargaan'     )->name('delete.file.penghargaan');

        Route::post('add-komentar-penghargaan',            'addKomentarPenghargaan'    )->name('add.komentar.penghargaan');
        Route::get('delete-komentar-penghargaan/{id}',     'deleteKomentarPenghargaan' )->name('delete.komentar.penghargaan');

        Route::post('add-kolaborasi-penghargaan',          'addKolaborasiPenghargaan'  )->name('add.kolaborasi.penghargaan');
        Route::get('delete-kolaborasi-penghargaan/{id}',   'deleteKolaborasiPenghargaan')->name('delete.kolaborasi.penghargaan');
    });

    Route::controller(SertifikasiController::class)->group(function () {
        Route::get('sertifikasi',                          'index'                     )->name('sertifikasi.index');
        Route::get('sertifikasi-dosen',                    'index'                     )->name('sertifikasi.dosen');
        Route::get('detail-sertifikasi/{id}',              'detailDataSertifikasi'     )->name('detail.sertifikasi');
        Route::post('add-sertifikasi',                     'addDataSertifikasi'        )->name('add.sertifikasi');
        Route::post('update-sertifikasi',                  'updateDataSertifikasi'     )->name('update.sertifikasi');
        Route::get('search-sertifikasi',                   'searchDataSertifikasi'     )->name('search.sertifikasi');
        Route::get('download-sertifikasi',                 'downloadDataSertifikasi'   )->name('download.sertifikasi');
        Route::get('delete-sertifikasi/{id}',              'deleteDataSertifikasi'     )->name('delete.sertifikasi');

        Route::post('upload-file-sertifikasi',             'uploadFileSertifikasi'     )->name('upload.file.sertifikasi');
        Route::get('download-file-sertifikasi/{id}',       'downloadFileSertifikasi'   )->name('download.file.sertifikasi');
        Route::delete('delete-file-sertifikasi/{id}',       'deleteFileSertifikasi'     )->name('delete.file.sertifikasi');

        Route::post('add-komentar-sertifikasi',            'addKomentarSertifikasi'    )->name('add.komentar.sertifikasi');
        Route::get('delete-komentar-sertifikasi/{id}',     'deleteKomentarSertifikasi' )->name('delete.komentar.sertifikasi');

        Route::post('add-kolaborasi-sertifikasi',          'addKolaborasiSertifikasi'  )->name('add.kolaborasi.sertifikasi');
        Route::get('delete-kolaborasi-sertifikasi/{id}',   'deleteKolaborasiSertifikasi')->name('delete.kolaborasi.sertifikasi');
    });

    Route::controller(AnggotaProfesiController::class)->group(function () {
        Route::get('anggota-profesi',                          'index'                     )->name('anggota-profesi.index');
        Route::get('anggota-profesi-dosen',                    'index'                     )->name('anggota-profesi.dosen');
        Route::get('detail-anggota-profesi/{id}',              'detailDataAnggotaProfesi'  )->name('detail.anggota-profesi');
        Route::post('add-anggota-profesi',                     'addDataAnggotaProfesi'     )->name('add.anggota-profesi');
        Route::post('update-anggota-profesi',                  'updateDataAnggotaProfesi'  )->name('update.anggota-profesi');
        Route::get('search-anggota-profesi',                   'searchDataAnggotaProfesi'  )->name('search.anggota-profesi');
        Route::get('download-anggota-profesi',                 'downloadDataAnggotaProfesi')->name('download.anggota-profesi');
        Route::get('delete-anggota-profesi/{id}',              'deleteDataAnggotaProfesi'  )->name('delete.anggota-profesi');

        Route::post('upload-file-anggota-profesi',             'uploadFileAnggotaProfesi'  )->name('upload.file.anggota-profesi');
        Route::get('download-file-anggota-profesi/{id}',       'downloadFileAnggotaProfesi')->name('download.file.anggota-profesi');
        Route::delete('delete-file-anggota-profesi/{id}',   'deleteFileAnggotaProfesi'  )->name('delete.file.anggota-profesi');

        Route::post('add-komentar-anggota-profesi',            'addKomentarAnggotaProfesi' )->name('add.komentar.anggota-profesi');
        Route::get('delete-komentar-anggota-profesi/{id}',     'deleteKomentarAnggotaProfesi')->name('delete.komentar.anggota-profesi');

        Route::post('add-kolaborasi-anggota-profesi',          'addKolaborasiAnggotaProfesi')->name('add.kolaborasi.anggota-profesi');
        Route::get('delete-kolaborasi-anggota-profesi/{id}',   'deleteKolaborasiAnggotaProfesi')->name('delete.kolaborasi.anggota-profesi');
    });
});

// Tahap 4A: Dynamic Rekognition Operational Engine (terpisah dari 10 kategori legacy)
Route::middleware(['auth', 'role:admin,dosen,penanggung_jawab,tendik'])
    ->prefix('rekognisi-dinamis/{slug}')
    ->where(['slug' => '[a-z][a-z0-9_-]{1,60}'])
    ->name('dynamic-rekognisi.')
    ->group(function () {
        Route::get('/', [DynamicRekognisiController::class, 'index'])->name('index');
        Route::get('/export', [DynamicRekognisiController::class, 'export'])->name('export');
        Route::get('/create', [DynamicRekognisiController::class, 'create'])->name('create');
        Route::post('/', [DynamicRekognisiController::class, 'store'])->name('store');
        Route::get('/{submission}', [DynamicRekognisiController::class, 'show'])->whereNumber('submission')->name('show');
        Route::get('/{submission}/edit', [DynamicRekognisiController::class, 'edit'])->whereNumber('submission')->name('edit');
        Route::put('/{submission}', [DynamicRekognisiController::class, 'update'])->whereNumber('submission')->name('update');
        Route::delete('/{submission}', [DynamicRekognisiController::class, 'destroy'])->whereNumber('submission')->name('destroy');

        // Sub-Tahap 4B.2: Workflow Pengajuan & Verifikasi Dynamic Rekognition
        Route::post('/{submission}/submit', [DynamicRekognisiController::class, 'submit'])->whereNumber('submission')->name('submit');
        Route::post('/{submission}/approve', [DynamicRekognisiController::class, 'approve'])->whereNumber('submission')->name('approve');
        Route::post('/{submission}/reject', [DynamicRekognisiController::class, 'reject'])->whereNumber('submission')->name('reject');

        // Sub-Tahap 4B.3: Komentar & Kolaborasi Dynamic Rekognition
        Route::post('/{submission}/comments', [DynamicRekognisiController::class, 'storeComment'])->whereNumber('submission')->name('comments.store');
        Route::delete('/{submission}/comments/{comment}', [DynamicRekognisiController::class, 'destroyComment'])->whereNumber(['submission', 'comment'])->name('comments.destroy');
        Route::post('/{submission}/collaborators', [DynamicRekognisiController::class, 'storeCollaborator'])->whereNumber('submission')->name('collaborators.store');
        Route::delete('/{submission}/collaborators/{collaborator}', [DynamicRekognisiController::class, 'destroyCollaborator'])->whereNumber(['submission', 'collaborator'])->name('collaborators.destroy');

        // Sub-Tahap 4B.6: Dynamic Evidence Management (disk privat, terotorisasi, form_field_id IS NULL)
        Route::post('/{submission}/files', [DynamicRekognisiController::class, 'storeFiles'])->whereNumber('submission')->name('files.store');
        Route::get('/{submission}/files/{file}/preview', [DynamicRekognisiController::class, 'previewFile'])->whereNumber(['submission', 'file'])->name('files.preview');
        Route::get('/{submission}/files/{file}/download', [DynamicRekognisiController::class, 'downloadFile'])->whereNumber(['submission', 'file'])->name('files.download');
        Route::delete('/{submission}/files/{file}', [DynamicRekognisiController::class, 'destroyFile'])->whereNumber(['submission', 'file'])->name('files.destroy');

        // Tahap M2 (Opsi A): Custom Field Upload Dokumen khusus Dynamic Rekognition (form_field_id terikat per field)
        Route::get('/{submission}/field-files/{field}/{file}/preview', [DynamicRekognisiController::class, 'previewFieldFile'])->whereNumber(['submission', 'field', 'file'])->name('field-files.preview');
        Route::get('/{submission}/field-files/{field}/{file}/download', [DynamicRekognisiController::class, 'downloadFieldFile'])->whereNumber(['submission', 'field', 'file'])->name('field-files.download');
        Route::delete('/{submission}/field-files/{field}/{file}', [DynamicRekognisiController::class, 'destroyFieldFile'])->whereNumber(['submission', 'field', 'file'])->name('field-files.destroy');
    });

Route::middleware(['auth'])->group(function () {
    Route::controller(PenelitianController::class)->group(function () {
        Route::get('penelitian-dosen', 'viewPagePenelitian')->name('penelitian.dosen');
        Route::get('detail-penelitian/{penelitian_id}', 'detailDataPenelitian')->name('detail.penelitian');
        Route::post('add-penelitian', 'addDataPenelitian')->name(name: 'add.penelitian');
        Route::post('update-penelitian', 'updateDataPenelitian')->name('update.penelitian');
        Route::get('search-penelitian', 'searchDataPenelitian')->name('search.penelitian');
        Route::get('download-penelitian', 'downloadDataPenelitian')->name('download.penelitian');
        Route::get('delete-penelitian/{penelitian_id}', 'deleteDataPenelitian')->name('delete.penelitian');

        Route::post('upload-file-penelitian', 'uploadFilePenelitian')->name('upload.file.penelitian');
        Route::get('download-file-penelitian/{file_id}', 'downloadFilePenelitian')->name('download.file.penelitian');
        Route::delete('delete-file-penelitian/{file_id}', 'deleteFilePenelitian')->name('delete.file.penelitian');

        Route::post('add-komentar-penelitian', 'addKomentarPenelitian')->name('add.komentar.penelitian');
        Route::get('delete-komentar-penelitian/{komentar_id}', 'deleteKomentarPenelitian')->name('delete.komentar.penelitian');

        Route::post('add-kolaborasi-penelitian', 'addKolaborasiPenelitian')->name('add.kolaborasi.penelitian');
        Route::get('delete-kolaborasi-penelitian/{kolaborasi_id}', 'deleteKolaborasiPenelitian')->name('delete.kolaborasi.penelitian');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::controller(PublikasiController::class)->group(function () {
        Route::get('publikasi-dosen', 'viewPagePublikasi')->name('publikasi.dosen');
        Route::get('detail-publikasi/{publikasi_id}', 'detailDataPublikasi')->name('detail.publikasi');
        Route::post('add-publikasi', 'addDataPublikasi')->name('add.publikasi');
        Route::post('update-publikasi', 'updateDataPublikasi')->name('update.publikasi');
        Route::get('search-publikasi', 'searchDataPublikasi')->name('search.publikasi');
        Route::get('download-publikasi', 'downloadDataPublikasi')->name('download.publikasi');
        Route::get('delete-publikasi/{publikasi_id}', 'deleteDataPublikasi')->name('delete.publikasi');

        Route::post('upload-file-publikasi', 'uploadFilePublikasi')->name('upload.file.publikasi');
        Route::get('download-file-publikasi/{file_id}', 'downloadFilePublikasi')->name('download.file.publikasi');
        Route::delete('delete-file-publikasi/{file_id}', 'deleteFilePublikasi')->name('delete.file.publikasi');

        Route::post('add-komentar-publikasi', 'addKomentarPublikasi')->name('add.komentar.publikasi');
        Route::get('delete-komentar-publikasi/{komentar_id}', 'deleteKomentarPublikasi')->name('delete.komentar.publikasi');

        Route::post('add-kolaborasi-publikasi', 'addKolaborasiPublikasi')->name('add.kolaborasi.publikasi');
        Route::get('delete-kolaborasi-publikasi/{kolaborasi_id}', 'deleteKolaborasiPublikasi')->name('delete.kolaborasi.publikasi');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::controller(HkiController::class)->group(function () {
        Route::get('hki-dosen', 'viewPageHki')->name('hki.dosen');
        Route::get('detail-hki/{hki_id}', 'detailDataHki')->name('detail.hki');
        Route::post('add-hki', 'addDataHki')->name('add.hki');
        Route::post('update-hki', 'updateDataHki')->name('update.hki');
        Route::get('search-hki', 'searchDataHki')->name('search.hki');
        Route::get('download-hki', 'downloadDataHki')->name('download.hki');
        Route::get('delete-hki/{hki_id}', 'deleteDataHki')->name('delete.hki');

        Route::post('upload-file-hki', 'uploadFileHki')->name('upload.file.hki');
        Route::get('download-file-hki/{file_id}', 'downloadFileHki')->name('download.file.hki');
        Route::delete('delete-file-hki/{file_id}', 'deleteFileHki')->name('delete.file.hki');

        Route::post('add-komentar-hki', 'addKomentarHki')->name('add.komentar.hki');
        Route::get('delete-komentar-hki/{komentar_id}', 'deleteKomentarHki')->name('delete.komentar.hki');

        Route::post('add-kolaborasi-hki', 'addKolaborasiHki')->name('add.kolaborasi.hki');
        Route::get('delete-kolaborasi-hki/{kolaborasi_id}', 'deleteKolaborasiHki')->name('delete.kolaborasi.hki');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::controller(PengabdianController::class)->group(function () {
        Route::get('pengabdian-dosen', 'viewPagePengabdian')->name('pengabdian.dosen');
        Route::get('detail-pengabdian/{pengabdian_id}', 'detailDataPengabdian')->name('detail.pengabdian');
        Route::post('add-pengabdian', 'addDataPengabdian')->name(name: 'add.pengabdian');
        Route::post('update-pengabdian', 'updateDataPengabdian')->name('update.pengabdian');
        Route::get('search-pengabdian', 'searchDataPengabdian')->name('search.pengabdian');
        Route::get('download-pengabdian', 'downloadDataPengabdian')->name('download.pengabdian');
        Route::get('delete-pengabdian/{pengabdian_id}', 'deleteDataPengabdian')->name('delete.pengabdian');

        Route::post('upload-file-pengabdian', 'uploadFilePengabdian')->name('upload.file.pengabdian');
        Route::get('download-file-pengabdian/{file_id}', 'downloadFilePengabdian')->name('download.file.pengabdian');
        Route::delete('delete-file-pengabdian/{file_id}', 'deleteFilePengabdian')->name('delete.file.pengabdian');

        Route::post('add-komentar-pengabdian', 'addKomentarPengabdian')->name('add.komentar.pengabdian');
        Route::get('delete-komentar-pengabdian/{komentar_id}', 'deleteKomentarPengabdian')->name('delete.komentar.pengabdian');

        Route::post('add-kolaborasi-pengabdian', 'addKolaborasiPengabdian')->name('add.kolaborasi.pengabdian');
        Route::get('delete-kolaborasi-pengabdian/{kolaborasi_id}', 'deleteKolaborasiPengabdian')->name('delete.kolaborasi.pengabdian');
    });
});

// Route::middleware(['auth'])->group(function () {
//     Route::controller(SuratTugasController::class)->group(function () {
//         Route::get('surat-tugas-dosen', 'viewSuratTugas')->name('surat.tugas');
//         Route::post('preview-surat-tugas', 'previewSuratTugas')->name('preview.surat');
//         Route::post('download-surat-tugas', 'downloadSuratTugas')->name('download.surat');
//     });
// });

Route::middleware(['auth'])->group(function () {
    Route::controller(SumberDayaController::class)->group(function () {
        Route::get('sumber-daya', 'viewPageSumberDaya')->name('sumber.daya');
        Route::get('buku-panduan/dokumen/{role}/preview', [SuperAdminPanduanController::class, 'previewDocument'])->name('guide-book.document.preview');
        Route::get('buku-panduan/dokumen/{role}', [SuperAdminPanduanController::class, 'downloadDocument'])->name('guide-book.document.download');
        Route::get('download-sumber-daya/{file_id}', 'downloadSumberDaya')->name('download.sumber.daya');
        Route::get('preview-sumber-daya/{file_id}', 'previewSumberDaya')->name('preview.sumber.daya');
        Route::get('preview-sumber-daya/{file_id}/file', 'streamPreviewSumberDaya')->name('preview.sumber.daya.file');
        Route::get('search-sumber-daya', 'searchSumberDaya')->name('search.sumber.daya');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(SumberDayaController::class)->group(function () {
        Route::post('upload-sumber-daya', 'uploadSumberDaya')->name('upload.sumber.daya');
        Route::delete('delete-sumber-daya/{file_id}', 'deleteSumberDaya')->name('delete.sumber.daya');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(VisiMisiController::class)->group(function () {
        Route::get('visi-misi', 'viewPageVisiMisi')->name('visi.misi');
        Route::post('add-visi', 'addDataVisi')->name('add.visi');
        Route::delete('delete-visi/{visi_id}', 'deleteVisi')->name('delete.visi');

        Route::post('add-misi', 'addDataMisi')->name('add.misi');
        Route::delete('delete-misi/{misi_id}', 'deleteMisi')->name('delete.misi');
    });
});

// Fitur Customer Service / Laporan & Saran
Route::middleware(['auth', 'role:admin,dosen,penanggung_jawab,tendik', 'throttle:10,1'])->group(function () {
    Route::post('laporan-saran', [FeedbackReportController::class, 'store'])->name('feedback-reports.store');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(FeedbackReportController::class)->group(function () {
        Route::get('laporan-saran', 'index')->name('feedback-reports.index');
        Route::get('laporan-saran/{report}', 'show')->whereNumber('report')->name('feedback-reports.show');
        Route::delete('laporan-saran/{report}', 'destroy')->whereNumber('report')->name('feedback-reports.destroy');
        Route::get('laporan-saran/{report}/foto/{photo}', 'previewPhoto')
            ->whereNumber('report')
            ->whereNumber('photo')
            ->name('feedback-reports.photo.preview');
    });
});

// Rute Pengujian Keamanan & Error 500 — hanya aktif pada environment local/testing
if (app()->environment(['local', 'testing'])) {
    Route::get('/test-500-error', function () {
        throw new \Exception('Simulasi unhandled server error untuk pengujian keamanan penanganan error terpusat.');
    })->name('test.500');

    Route::get('/preview-500-error', function () {
        return response()->view('errors.500', [
            'incidentId' => 'INC-' . date('Ymd') . '-EXAMPLE',
            'message' => 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi.',
        ], 500);
    })->name('preview.500');
}
