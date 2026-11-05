<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HkiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\VisiMisiController;
use App\Http\Controllers\PublikasiController;
use App\Http\Controllers\RekognisiController;
use App\Http\Controllers\RekognisiLainnyaController;
use App\Http\Controllers\VisitingLectureController;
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

});



Route::controller(AuthController::class)->group(function () {
    Route::get('login', 'viewLogin')->name('login');
    Route::post('login-check', 'loginCheck')->name('login.check');
});


Route::middleware(['auth'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', function () {
        $title = 'Profil Dosen';
        $description = 'Pantau dan kelola data profil Anda secara efisien';
        return view('profile.profile', compact('title', 'description'));
    })->name('profile');
});

Route::middleware(['auth'])->group(function () {
    Route::controller(HomeController::class)->group(function () {
        Route::get('home', 'viewPageHome')->name('home');
    });
});
Route::middleware(['auth'])->group(function () {
    Route::controller(DosenController::class)->group(function () {
        Route::get('kelola-dosen', 'viewManageDosen')->name('kelola.dosen');
        Route::get('detail-dosen/{dosen_id}', 'detailDataDosen')->name('detail.dosen');
        Route::post('update-dosen', 'updateDataDosen')->name('update.dosen');
        Route::get('search-dosen', 'searchDataDosen')->name('search.dosen');
        Route::get('download-dosen', 'downloadDataDosen')->name('download.dosen');
        Route::post('read-notifikasi', 'readNotifikasi')->name('read.notifikasi');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(DosenController::class)->group(function () {
        Route::post('add-dosen', 'addDataDosen')->name('add.dosen');
        Route::get('delete-dosen/{dosen_id}', 'deleteDataDosen')->name('delete.dosen');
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
        Route::get('delete-rekognisi/{rekognisi_id}', 'deleteDataRekognisi')->name('delete.rekognisi');

        Route::post('upload-file-rekognisi', 'uploadFileRekognisi')->name('upload.file.rekognisi');
        Route::get('download-file-rekognisi/{file_id}', 'downloadFileRekognisi')->name('download.file.rekognisi');
        Route::get('delete-file-rekognisi/{file_id}', 'deleteFileRekognisi')->name('delete.file.rekognisi');

        Route::post('add-komentar-rekognisi', 'addKomentarRekognisi')->name('add.komentar.rekognisi');
        Route::get('delete-komentar-rekognisi/{komentar_id}', 'deleteKomentarRekognisi')->name('delete.komentar.rekognisi');

        Route::post('add-kolaborasi-rekognisi', 'addKolaborasiRekognisi')->name('add.kolaborasi.rekognisi');
        Route::get('delete-kolaborasi-rekognisi/{kolaborasi_id}', 'deleteKolaborasiRekognisi')->name('delete.kolaborasi.rekognisi');
    });

    Route::controller(RekognisiLainnyaController::class)->group(function () {
        // Static routes FIRST (before wildcard {id})
        Route::get ('rekognisi-lainnya',                    'index'          )->name('rekognisi-lainnya.index');
        Route::get ('rekognisi-lainnya/search',             'search'         )->name('rekognisi-lainnya.search');
        Route::get ('rekognisi-lainnya/download',           'exportExcel'    )->name('rekognisi-lainnya.export');
        Route::post('rekognisi-lainnya/simpan',             'store'          )->name('rekognisi-lainnya.store');
        // Wildcard routes
        Route::get ('rekognisi-lainnya/{id}',               'show'           )->name('rekognisi-lainnya.show');
        Route::post('rekognisi-lainnya/{id}/update',        'update'         )->name('rekognisi-lainnya.update');
        Route::get ('rekognisi-lainnya/{id}/hapus',         'destroy'        )->name('rekognisi-lainnya.destroy');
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
        Route::get('delete-file-visiting-lecture/{id}',     'deleteFileVisitingLecture'  )->name('delete.file.visiting-lecture');

        Route::post('add-komentar-visiting-lecture',       'addKomentarVisitingLecture' )->name('add.komentar.visiting-lecture');
        Route::get('delete-komentar-visiting-lecture/{id}','deleteKomentarVisitingLecture')->name('delete.komentar.visiting-lecture');

        Route::post('add-kolaborasi-visiting-lecture',     'addKolaborasiVisitingLecture')->name('add.kolaborasi.visiting-lecture');
        Route::get('delete-kolaborasi-visiting-lecture/{id}','deleteKolaborasiVisitingLecture')->name('delete.kolaborasi.visiting-lecture');
    });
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
        Route::get('delete-file-penelitian/{file_id}', 'deleteFilePenelitian')->name('delete.file.penelitian');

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
        Route::get('delete-file-publikasi/{file_id}', 'deleteFilePublikasi')->name('delete.file.publikasi');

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
        Route::get('delete-file-hki/{file_id}', 'deleteFileHki')->name('delete.file.hki');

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
        Route::get('delete-file-pengabdian/{file_id}', 'deleteFilePengabdian')->name('delete.file.pengabdian');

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
        Route::get('download-sumber-daya/{file_id}', 'downloadSumberDaya')->name('download.sumber.daya');
        Route::get('search-sumber-daya', 'searchSumberDaya')->name('search.sumber.daya');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(SumberDayaController::class)->group(function () {
        Route::post('upload-sumber-daya', 'uploadSumberDaya')->name('upload.sumber.daya');
        Route::get('delete-sumber-daya/{file_id}', 'deleteSumberDaya')->name('delete.sumber.daya');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::controller(VisiMisiController::class)->group(function () {
        Route::get('visi-misi', 'viewPageVisiMisi')->name('visi.misi');
        Route::post('add-visi', 'addDataVisi')->name('add.visi');
        Route::get('delete-visi/{visi_id}', 'deleteVisi')->name('delete.visi');

        Route::post('add-misi', 'addDataMisi')->name('add.misi');
        Route::get('delete-misi/{misi_id}', 'deleteMisi')->name('delete.misi');
    });
});
