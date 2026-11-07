<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\VisitingLecture;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use App\Models\FileRekognisi;
use App\Models\KomentarRekognisi;
use Illuminate\Support\Facades\DB;
use App\Models\KolaboratorRekognisi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use App\Exports\RekognisiExport;
use App\Exports\RekognisiDosenExport;
use Maatwebsite\Excel\Facades\Excel;

class RekognisiController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    public function viewPageRekognisi()
    {
        $filterRekognisiOnly = function ($q) {
            $q->where(function ($sub) {
                $sub->where('kategori', 'Rekognisi')
                    ->orWhereNull('kategori');
            });
        };

        if (Auth::user()->role === 'admin') {
            $rekognisi = Rekognisi::where($filterRekognisiOnly)->get();
            $dosen = Dosen::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;

            $rekognisi = $dosenId ? Rekognisi::where($filterRekognisiOnly)
                ->where(function ($query) use ($dosenId) {
                    $query->where('dosen_id', $dosenId)
                        ->orWhereIn('id', function ($sub) use ($dosenId) {
                            $sub->select('rekognisi_id')
                                ->from('kolaborator_rekognisi')
                                ->where('dosen_id', $dosenId);
                        });
                })
                ->get() : collect();
        }

        return view('dashboard.rekognisi-dosen.rekognisi', [
            'rekognisi' => $rekognisi,
            'dosen' => $dosen ?? []
        ]);
    }

    public static function getConsolidatedRekognisiData(?int $dosenId = null)
    {
        $items = collect();

        // 1. Rekognisi
        $q = Rekognisi::where(function ($q) {
            $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
        });
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('rekognisi_id')->from('kolaborator_rekognisi')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'rekognisi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Rekognisi',
                'bentuk_rekognisi' => $r->bentuk_rekognisi,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-rekognisi/' . $r->id),
                'delete_url' => url('/delete-rekognisi/' . $r->id),
            ]);
        }

        // 2. Publikasi
        $q = \App\Models\Publikasi::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('publikasi_id')->from('kolaborator_publikasi')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'publikasi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Publikasi',
                'bentuk_rekognisi' => $r->judul,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-publikasi/' . $r->id),
                'delete_url' => url('/delete-publikasi/' . $r->id),
            ]);
        }

        // 3. Hak Kekayaan Intelektual (HKI)
        $q = \App\Models\Hki::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('hki_id')->from('kolaborator_hki')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'hki',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Hak Kekayaan Intelektual',
                'bentuk_rekognisi' => $r->judul,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-hki/' . $r->id),
                'delete_url' => url('/delete-hki/' . $r->id),
            ]);
        }

        // 4. Penelitian
        $q = \App\Models\Penelitian::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('penelitian_id')->from('kolaborator_penelitian')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'penelitian',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Penelitian',
                'bentuk_rekognisi' => $r->judul,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-penelitian/' . $r->id),
                'delete_url' => url('/delete-penelitian/' . $r->id),
            ]);
        }

        // 5. Pengabdian
        $q = \App\Models\Pengabdian::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('pengabdian_id')->from('kolaborator_pengabdian')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'pengabdian',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Pengabdian',
                'bentuk_rekognisi' => $r->jabatan . ' - ' . ($r->sumber_dana ?? 'Pengabdian'),
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-pengabdian/' . $r->id),
                'delete_url' => url('/delete-pengabdian/' . $r->id),
            ]);
        }

        // 6. Visiting Lecture
        $q = \App\Models\VisitingLecture::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('visiting_lecture_id')->from('kolaborator_visiting_lectures')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'visiting_lecture',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Visiting Lecture',
                'bentuk_rekognisi' => $r->judul_kegiatan,
                'tahun' => (int) $r->tahun_kegiatan,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-visiting-lecture/' . $r->id),
                'delete_url' => url('/delete-visiting-lecture/' . $r->id),
            ]);
        }

        // 7. Rekognisi Lainnya
        $q = \App\Models\RekognisiLainnya::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('rekognisi_lainnya_id')->from('kolaborator_rekognisi_lainnyas')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'rekognisi_lainnya',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Rekognisi Lainnya',
                'bentuk_rekognisi' => $r->judul_rekognisi,
                'tahun' => (int) $r->tahun_rekognisi,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/rekognisi-lainnya/' . $r->id),
                'delete_url' => url('/rekognisi-lainnya/' . $r->id . '/hapus'),
            ]);
        }

        // 8. Penghargaan
        $q = \App\Models\Penghargaan::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('penghargaan_id')->from('kolaborator_penghargaans')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'penghargaan',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Penghargaan',
                'bentuk_rekognisi' => $r->nama_penghargaan,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-penghargaan/' . $r->id),
                'delete_url' => url('/delete-penghargaan/' . $r->id),
            ]);
        }

        // 9. Sertifikasi
        $q = \App\Models\Sertifikasi::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('sertifikasi_id')->from('kolaborator_sertifikasis')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'source' => 'sertifikasi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Sertifikasi',
                'bentuk_rekognisi' => $r->jenis_sertifikasi . ($r->no_sk ? ' (SK: ' . $r->no_sk . ')' : ''),
                'tahun' => (int) $r->tahun_sertifikasi,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-sertifikasi/' . $r->id),
                'delete_url' => url('/delete-sertifikasi/' . $r->id),
            ]);
        }

        // 10. Anggota Profesi
        $q = \App\Models\AnggotaProfesi::query();
        if ($dosenId) {
            $q->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($c) use ($dosenId) {
                        $c->select('anggota_profesi_id')->from('kolaborator_anggota_profesis')->where('dosen_id', $dosenId);
                    });
            });
        }
        foreach ($q->get() as $r) {
            $th = (int) date('Y');
            if (preg_match('/(\d{4})/', $r->periode_keanggotaan, $m)) {
                $th = (int) $m[1];
            }
            $items->push((object)[
                'id' => $r->id,
                'source' => 'anggota_profesi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Anggota Profesi',
                'bentuk_rekognisi' => $r->nama_organisasi . ($r->peran_jabatan ? ' (' . $r->peran_jabatan . ')' : ''),
                'tahun' => $th,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-anggota-profesi/' . $r->id),
                'delete_url' => url('/delete-anggota-profesi/' . $r->id),
            ]);
        }

        return $items->sortByDesc('created_at')->values();
    }

    public function viewPageRekognisiDosen()
    {
        $dosenId = Auth::user()->role === 'admin' ? null : Auth::user()->dosen?->id;
        $rekognisi = self::getConsolidatedRekognisiData($dosenId);
        $dosen = Auth::user()->role === 'admin' ? Dosen::all() : [];

        return view('dashboard.rekognisi-dosen.rekognisi-dosen', [
            'rekognisi' => $rekognisi,
            'dosen' => $dosen
        ]);
    }

    public function searchDataRekognisiHub(Request $request)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');

        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak']) && empty($status)) {
            $status = $keyword;
            $keyword = null;
        } elseif (is_numeric($keyword) && strlen($keyword) === 4 && (int)$keyword >= 2000 && (int)$keyword <= 2050 && empty($tahun)) {
            $tahun = $keyword;
            $keyword = null;
        }

        $dosenId = Auth::user()->role === 'admin' ? null : Auth::user()->dosen?->id;
        $collection = self::getConsolidatedRekognisiData($dosenId);

        if ($status && $status !== 'Semua') {
            $collection = $collection->filter(function ($item) use ($status) {
                return strcasecmp($item->status, $status) === 0;
            });
        }

        if ($tahun) {
            $collection = $collection->filter(function ($item) use ($tahun) {
                return (string) $item->tahun === (string) $tahun;
            });
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $kw = strtolower(trim($keyword));
            $collection = $collection->filter(function ($item) use ($kw) {
                return str_contains(strtolower($item->nama_dosen ?? ''), $kw)
                    || str_contains(strtolower($item->kategori ?? ''), $kw)
                    || str_contains(strtolower($item->bentuk_rekognisi ?? ''), $kw)
                    || str_contains(strtolower((string) $item->tahun), $kw)
                    || str_contains(strtolower($item->status ?? ''), $kw);
            });
        }

        return response()->json($collection->values());
    }

    public function detailDataRekognisi($id)
    {
        $rekognisi = Rekognisi::where('id', $id)->first();

        // Data sudah dihapus / tidak ada: jangan tampilkan halaman error
        if (!$rekognisi) {
            return redirect('/home')->with('error', 'Data rekognisi sudah dihapus atau tidak lagi tersedia.');
        }

        // Jika jenis rekognisi adalah Visiting Lecture, arahkan ke detail visiting lecture
        if ($rekognisi->kategori === 'Visiting Lecture') {
            $vl = VisitingLecture::where('dosen_id', $rekognisi->dosen_id)
                ->where('judul_kegiatan', $rekognisi->bentuk_rekognisi)
                ->first();
            if (!$vl) {
                $vl = VisitingLecture::where('dosen_id', $rekognisi->dosen_id)
                    ->where('tahun_kegiatan', $rekognisi->tahun)
                    ->first();
            }
            if ($vl) {
                return redirect()->route('detail.visiting-lecture', $vl->id);
            }
            return redirect()->route('visiting-lecture.index');
        }

        // Jika jenis rekognisi adalah Rekognisi Lainnya, arahkan ke detail rekognisi lainnya
        if ($rekognisi->kategori === 'Rekognisi Lainnya') {
            $rl = \App\Models\RekognisiLainnya::where('dosen_id', $rekognisi->dosen_id)
                ->where('judul_rekognisi', $rekognisi->bentuk_rekognisi)
                ->first();
            if (!$rl) {
                $rl = \App\Models\RekognisiLainnya::where('dosen_id', $rekognisi->dosen_id)
                    ->where('tahun_rekognisi', $rekognisi->tahun)
                    ->first();
            }
            if ($rl) {
                return redirect()->route('rekognisi-lainnya.show', $rl->id);
            }
            return redirect()->route('rekognisi-lainnya.index');
        }

        // Jika jenis rekognisi adalah Penghargaan, arahkan ke detail penghargaan
        if ($rekognisi->kategori === 'Penghargaan') {
            $ph = \App\Models\Penghargaan::where('dosen_id', $rekognisi->dosen_id)
                ->where('nama_penghargaan', $rekognisi->bentuk_rekognisi)
                ->first();
            if (!$ph) {
                $ph = \App\Models\Penghargaan::where('dosen_id', $rekognisi->dosen_id)
                    ->where('tahun', $rekognisi->tahun)
                    ->first();
            }
            if ($ph) {
                return redirect()->route('detail.penghargaan', $ph->id);
            }
            return redirect()->route('penghargaan.index');
        }

        $fileRekognisi = FileRekognisi::where('rekognisi_id', $rekognisi->id)->get();
        $komentarRekognisi = KomentarRekognisi::where('rekognisi_id', $rekognisi->id)->get();
        $dosen = Dosen::all();
        $kolaborator = KolaboratorRekognisi::where('rekognisi_id', $rekognisi->id)->get();

        return view('dashboard.rekognisi-dosen.detail-rekognisi', [
            'rekognisi' => $rekognisi,
            'fileRekognisi' => $fileRekognisi,
            'komentarRekognisi' => $komentarRekognisi,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
        ]);
    }

    public function updateDataRekognisi(Request $request)
    {
        $request->validate([
            'bentuk_rekognisi' => 'required|string',
            'tahun' => 'required|integer',
            'penyelenggara' => 'nullable|string',
            'tingkat' => 'nullable|string',
            'status' => 'nullable|string',
        ]);

        $auth = Auth::user();

        if ($auth->role === 'dosen') {
            $dosen = $auth->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }
            $userSend = $dosen;
        } else {
            $userSend = $auth->admin;
        }

        $rekognisi = Rekognisi::find($request->id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
        $rekognisi->tahun = $request->tahun;
        $rekognisi->penyelenggara = $request->penyelenggara;
        $rekognisi->tingkat = $request->tingkat;
        if ($request->status) {
            $rekognisi->status = $request->status;
        }
        $rekognisi->update();

        $user = $rekognisi->dosen->user;

        $id = $request->id;
        if ($request->status === 'Diajukan') {
            Notifikasi::create([
                'nama_pengirim' => $userSend->nama_lengkap,
                'profile_pengirim' => $userSend->foto_profile,
                'user_id' => 2,
                'komentar' => "Data rekognisi telah diajukan untuk diperiksa.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $userSend->nama_lengkap,
                'profile_pengirim' => $userSend->foto_profile,
                'user_id' => $user->id,
                'komentar' => "Data rekognisi anda telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $userSend->nama_lengkap,
                'profile_pengirim' => $userSend->foto_profile,
                'user_id' => $user->id,
                'komentar' => "Data rekognisi anda telah disetujui cek detail rekognisi.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        }
        return response()->json(['message' => 'Data Rekognisi berhasil diperbarui!'], 200);
    }

    // public function addDataRekognisi(Request $request)
    // {
    //     $request->validate([
    //         'bentuk_rekognisi' => 'required|string',
    //         'tahun' => 'required|integer',
    //         'penyelenggara' => 'nullable|string',
    //         'tingkat' => 'nullable|string',
    //     ]);

    //     $user = Auth::user();
    //     if ($user->role !== 'dosen') {
    //         return response()->json(['error' => 'Unauthorized'], 403);
    //     }
    //     $dosen = Auth::user()->dosen;

    //     if (!$dosen) {
    //         return response()->json(['error' => 'Dosen tidak ditemukan'], 404);
    //     }

    //     $rekognisi = new Rekognisi();
    //     $rekognisi->dosen_id = $dosen->id;
    //     $rekognisi->nama_dosen = $dosen->nama_lengkap;
    //     $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
    //     $rekognisi->tahun = $request->tahun;
    //     $rekognisi->penyelenggara = $request->penyelenggara;
    //     $rekognisi->tingkat = $request->tingkat;
    //     $rekognisi->status = 'Draft';
    //     $rekognisi->save();

    //     return response()->json(['message' => 'Data Rekognisi berhasil ditambahkan!'], 200);
    // }

    public function addDataRekognisi(Request $request)
    {
        $this->validasiBukti($request);
        $user = Auth::user();

        if ($user->role === 'admin') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'required|string',
                'bentuk_rekognisi' => 'required|string',
                'tahun' => 'required|integer',
                'penyelenggara' => 'nullable|string',
                'tingkat' => 'nullable|string',
            ]);

            $dosenId = $request->dosen_id;
            $namaDosen = $request->nama_dosen;
        } elseif ($user->role === 'dosen') {
            $request->validate([
                'bentuk_rekognisi' => 'required|string',
                'tahun' => 'required|integer',
                'penyelenggara' => 'nullable|string',
                'tingkat' => 'nullable|string',
            ]);

            $dosen = $user->dosen;

            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }

            $dosenId = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $rekognisi = new Rekognisi();
        $rekognisi->dosen_id = $dosenId;
        $rekognisi->nama_dosen = $namaDosen;
        $rekognisi->kategori = 'Rekognisi';
        $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
        $rekognisi->tahun = $request->tahun;
        $rekognisi->penyelenggara = $request->penyelenggara;
        $rekognisi->tingkat = $request->tingkat;
        $rekognisi->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $rekognisi->save();
        $this->simpanBukti($request, \App\Models\FileRekognisi::class, 'rekognisi_id', $rekognisi->id, 'file-rekognisi');

        return response()->json(['message' => 'Data Rekognisi berhasil ditambahkan!'], 200);
    }


    public function searchDataRekognisi(Request $request, bool $onlyRekognisi = true)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');

        // Jika keyword berupa nama status tab atau angka tahun
        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'])) {
            $status = $keyword;
            $keyword = null;
        } elseif (is_numeric($keyword) && strlen($keyword) === 4 && (int)$keyword >= 2000 && (int)$keyword <= 2050) {
            $tahun = $keyword;
            $keyword = null;
        }

        $user = Auth::user();
        $query = Rekognisi::query();

        if ($onlyRekognisi) {
            $query->where(function ($sub) {
                $sub->where('kategori', 'Rekognisi')
                    ->orWhereNull('kategori');
            });
        }

        if ($user->role === 'dosen') {
            $dosenId = $user->dosen?->id;
            if (!$dosenId) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('rekognisi_id')->from('kolaborator_rekognisi')->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('kategori', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('nama_dosen', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('bentuk_rekognisi', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('jenis', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('jabatan', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('penyelenggara', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('tingkat', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('status', 'LIKE', '%' . $keyword . '%');
            });
        }

        $results = $query->get();
        return response()->json($results);
    }

    public function downloadDataRekognisi()
    {
        return Excel::download(new RekognisiExport, 'data_rekognisi.xlsx');
    }

    public function downloadDataRekognisiDosen()
    {
        return Excel::download(new RekognisiDosenExport, 'data-rekognisi-dosen.xlsx');
    }

    public function deleteDataRekognisi($id)
    {
        DB::beginTransaction();
        try {
            $rekognisi = Rekognisi::find($id);
            if ($rekognisi && $rekognisi->kategori === 'Visiting Lecture') {
                $vl = VisitingLecture::where('dosen_id', $rekognisi->dosen_id)
                    ->where('judul_kegiatan', $rekognisi->bentuk_rekognisi)
                    ->first();
                if ($vl) {
                    $vl->delete();
                }
            }

            if ($rekognisi && $rekognisi->kategori === 'Rekognisi Lainnya') {
                $rl = \App\Models\RekognisiLainnya::where('dosen_id', $rekognisi->dosen_id)
                    ->where('judul_rekognisi', $rekognisi->bentuk_rekognisi)
                    ->first();
                if ($rl) {
                    $rl->delete();
                }
            }

            if ($rekognisi && $rekognisi->kategori === 'Penghargaan') {
                $ph = \App\Models\Penghargaan::where('dosen_id', $rekognisi->dosen_id)
                    ->where('nama_penghargaan', $rekognisi->bentuk_rekognisi)
                    ->first();
                if ($ph) {
                    $ph->delete();
                }
            }

            FileRekognisi::where('rekognisi_id', $id)->delete();
            KolaboratorRekognisi::where('rekognisi_id', $id)->delete();
            KomentarRekognisi::where('rekognisi_id', $id)->delete();
            Rekognisi::where('id', $id)->delete();
            Notifikasi::where('url', 'detail-rekognisi/' . $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data rekognisi berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function uploadFileRekognisi(Request $request)
    {
        $request->validate([
            'namaFile' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,docx,ppt,xlsx,xls,jpg,jpeg,png|max:5120',
        ], $this->pesanValidasiBukti());

        $file = $request->file('file');
        $fileSize = $file->getSize();
        $ext = $file->getClientOriginalExtension();

        $inputName = trim($request->input('namaFile', ''));
        if (empty($inputName)) {
            $fileName = $file->getClientOriginalName();
        } else {
            $inputName = preg_replace('/\.' . preg_quote($ext, '/') . '$/i', '', $inputName);
            $inputName = preg_replace('/[^\w\-. ()]/u', '_', $inputName);
            $fileName = $inputName . '.' . $ext;
        }

        $subfolder = uniqid();
        $targetDir = 'storage/file/file-rekognisi/' . $subfolder;
        $fullTargetDir = public_path($targetDir);
        if (!file_exists($fullTargetDir)) {
            mkdir($fullTargetDir, 0777, true);
        }
        $file->move($fullTargetDir, $fileName);
        $filePath = $targetDir . '/' . $fileName;
        $tipe = 'none';
        if ($file->getClientMimeType() == 'application/pdf') {
            $tipe = 'pdf';
        } else if ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $tipe = 'docx';
        } else if ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
            $tipe = 'xlsx';
        } else if (
            $file->getClientMimeType() == 'image/jpeg' ||
            $file->getClientMimeType() == 'image/png' ||
            $file->getClientMimeType() == 'image/jpg'
        ) {
            $tipe = 'gambar';
        }

        $fileRekognisi = FileRekognisi::create([
            'rekognisi_id' => $request->rekognisi_id,
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File rekognisi berhasil diunggah.'], 200);
    }

    function deleteFileRekognisi($id)
    {
        $file_rekognisi = FileRekognisi::find($id);
        $filePath = public_path($file_rekognisi->file_path);
        if ($file_rekognisi) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_rekognisi->delete();
        }
        return response()->json(['success' => 'File rekognisi berhasil dihapus.'], 200);
    }

    public function downloadFileRekognisi($id)
    {
        $file_rekognisi = FileRekognisi::findOrFail($id);

        $filePath = public_path($file_rekognisi->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function addKomentarRekognisi(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string',
            'rekognisi_id' => 'required|string',
        ]);

        $admin = Auth::user()->admin;

        if (!$admin) {
            return response()->json(['error' => 'Admiin tidak ditemukan'], 404);
        }

        $rekognisi = Rekognisi::find($request->rekognisi_id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        $user = $rekognisi->dosen->user;
        $rekognisi_id = $request->rekognisi_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarRekognisi();
        $db_komentar->foto_profile = $admin->foto_profile;
        $db_komentar->nama_lengkap = $admin->nama_lengkap;
        $db_komentar->rekognisi_id = $rekognisi_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        $auth = Auth::user();

        if ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        Notifikasi::create([
            'nama_pengirim' => $userSend->nama_lengkap,
            'profile_pengirim' => $userSend->foto_profile,
            'user_id' => $user->id,
            'komentar' => "Rekognisi anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail rekognisi.",
            'created_at' => now(),
            'url' => 'detail-rekognisi/' . $rekognisi_id,
        ]);

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarRekognisi($id)
    {
        $deleted = KomentarRekognisi::where('id', $id)->delete();
        if ($deleted) {
            return response()->json(['success' => 'Data komentar rekognisi berhasil dihapus.'], 200);
        } else {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }
    }

    public function addKolaborasiRekognisi(Request $request)
    {
        $request->validate([
            'dosen_id' => 'required|string',
            'rekognisi_id' => 'required|string',
        ]);

        $dosen_id = $request->dosen_id;
        $rekognisi_id = $request->rekognisi_id;

        $kolaborator = new KolaboratorRekognisi();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->rekognisi_id = $rekognisi_id;
        $kolaborator->save();

        $dosen = Dosen::find($request->dosen_id);

        $rekognisi = Rekognisi::find($request->rekognisi_id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        if (!$dosen) {
            return response()->json(['error' => 'Data dosen tidak ditemukan'], 404);
        }

        $user = $dosen->user;

        $auth = Auth::user();

        if ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        Notifikasi::create([
            'nama_pengirim' => $userSend->nama_lengkap,
            'profile_pengirim' => $userSend->foto_profile,
            'user_id' => $user->id,
            'komentar' => "Anda telah ditambahkan sebagai kolaborator rekognisi silahkan cek detail rekognisi.",
            'created_at' => now(),
            'url' => 'detail-rekognisi/' . $rekognisi_id,
        ]);

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiRekognisi($id)
    {
        $deleted = KolaboratorRekognisi::where('id', operator: $id)->delete();
        if ($deleted) {
            return response()->json(['success' => 'Data kolaborator rekognisi berhasil dihapus.'], 200);
        } else {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }
    }
}