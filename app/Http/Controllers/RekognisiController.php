<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Services\DynamicFormService;
use App\Services\SecurityAuditService;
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

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $rekognisi = Rekognisi::where($filterRekognisiOnly)->get();
            $dosen = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            $rekognisi = !empty($dosenIds) ? Rekognisi::where($filterRekognisiOnly)
                ->where(function ($query) use ($dosenIds) {
                    $query->whereIn('dosen_id', $dosenIds)
                        ->orWhereIn('id', function ($sub) use ($dosenIds) {
                            $sub->select('rekognisi_id')
                                ->from('kolaborator_rekognisi')
                                ->whereIn('dosen_id', $dosenIds);
                        });
                })
                ->get() : collect();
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
            'dosen' => $dosen ?? [],
            'coreFields' => DynamicFormService::getCoreFieldsMap('rekognisi'),
            'customFields' => DynamicFormService::getActiveCustomFields('rekognisi'),
        ]);
    }

    public static function getConsolidatedRekognisiData(int|array|null $dosenFilter = null, ?\App\Models\User $user = null)
    {
        $items = collect();
        $activeUser = $user ?? Auth::user();
        $dosenIds = is_array($dosenFilter) ? $dosenFilter : ($dosenFilter !== null ? [$dosenFilter] : null);
        $applyFilter = function ($q, string $collabTable, string $fkCol) use ($dosenIds) {
            if ($dosenIds === null) {
                return;
            }
            if (empty($dosenIds)) {
                $q->whereRaw('1 = 0');
                return;
            }
            $q->where(function ($sub) use ($dosenIds, $collabTable, $fkCol) {
                $sub->whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($c) use ($dosenIds, $collabTable, $fkCol) {
                        $c->select($fkCol)->from($collabTable)->whereIn('dosen_id', $dosenIds);
                    });
            });
        };

        // 1. Rekognisi
        $q = Rekognisi::where(function ($q) {
            $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
        });
        $applyFilter($q, 'kolaborator_rekognisi', 'rekognisi_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'rekognisi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Rekognisi',
                'bentuk_rekognisi' => $r->bentuk_rekognisi,
                'tingkat' => $r->tingkat,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-rekognisi/' . $r->id),
                'delete_url' => url('/delete-rekognisi/' . $r->id),
            ]);
        }

        // 2. Publikasi
        $q = \App\Models\Publikasi::query();
        $applyFilter($q, 'kolaborator_publikasi', 'publikasi_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'publikasi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Publikasi',
                'bentuk_rekognisi' => $r->judul,
                'tingkat' => $r->tingkat_rekognisi,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-publikasi/' . $r->id),
                'delete_url' => url('/delete-publikasi/' . $r->id),
            ]);
        }

        // 3. Hak Kekayaan Intelektual (HKI)
        $q = \App\Models\Hki::query();
        $applyFilter($q, 'kolaborator_hki', 'hki_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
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
        $applyFilter($q, 'kolaborator_penelitian', 'penelitian_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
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
        $applyFilter($q, 'kolaborator_pengabdian', 'pengabdian_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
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
        $applyFilter($q, 'kolaborator_visiting_lectures', 'visiting_lecture_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'visiting_lecture',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Visiting Lecture',
                'bentuk_rekognisi' => $r->judul_kegiatan,
                'tingkat' => $r->tingkat_rekognisi,
                'tahun' => (int) $r->tahun_kegiatan,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-visiting-lecture/' . $r->id),
                'delete_url' => url('/delete-visiting-lecture/' . $r->id),
            ]);
        }

        // 7. Rekognisi Lainnya
        $q = \App\Models\RekognisiLainnya::query();
        $applyFilter($q, 'kolaborator_rekognisi_lainnyas', 'rekognisi_lainnya_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'rekognisi_lainnya',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Rekognisi Lainnya',
                'bentuk_rekognisi' => $r->judul_rekognisi,
                'tingkat' => $r->tingkat_rekognisi,
                'tahun' => (int) $r->tahun_rekognisi,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/rekognisi-lainnya/' . $r->id),
                'delete_url' => url('/rekognisi-lainnya/' . $r->id . '/hapus'),
            ]);
        }

        // 8. Penghargaan
        $q = \App\Models\Penghargaan::query();
        $applyFilter($q, 'kolaborator_penghargaans', 'penghargaan_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'penghargaan',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Penghargaan',
                'bentuk_rekognisi' => $r->nama_penghargaan,
                'tingkat' => $r->tingkat_penghargaan,
                'tahun' => (int) $r->tahun,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-penghargaan/' . $r->id),
                'delete_url' => url('/delete-penghargaan/' . $r->id),
            ]);
        }

        // 9. Sertifikasi
        $q = \App\Models\Sertifikasi::query();
        $applyFilter($q, 'kolaborator_sertifikasis', 'sertifikasi_id');
        foreach ($q->get() as $r) {
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'sertifikasi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Sertifikasi',
                'bentuk_rekognisi' => $r->jenis_sertifikasi . ($r->no_sk ? ' (SK: ' . $r->no_sk . ')' : ''),
                'tingkat' => $r->tingkat_rekognisi,
                'tahun' => (int) $r->tahun_sertifikasi,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-sertifikasi/' . $r->id),
                'delete_url' => url('/delete-sertifikasi/' . $r->id),
            ]);
        }

        // 10. Anggota Profesi
        $q = \App\Models\AnggotaProfesi::query();
        $applyFilter($q, 'kolaborator_anggota_profesis', 'anggota_profesi_id');
        foreach ($q->get() as $r) {
            $th = (int) date('Y');
            if (preg_match('/(\d{4})/', $r->periode_keanggotaan, $m)) {
                $th = (int) $m[1];
            }
            $items->push((object)[
                'id' => $r->id,
                'dosen_id' => $r->dosen_id,
                'source' => 'anggota_profesi',
                'nama_dosen' => $r->nama_dosen,
                'kategori' => 'Anggota Profesi',
                'bentuk_rekognisi' => $r->nama_organisasi . ($r->peran_jabatan ? ' (' . $r->peran_jabatan . ')' : ''),
                'tingkat' => $r->jenis_organisasi,
                'tahun' => $th,
                'status' => $r->status,
                'created_at' => $r->created_at,
                'detail_url' => url('/detail-anggota-profesi/' . $r->id),
                'delete_url' => url('/delete-anggota-profesi/' . $r->id),
            ]);
        }

        // 11. Dynamic Rekognition (kategori custom aktif buatan Super Admin; terisolasi dari mode Super Admin)
        if (! $activeUser || $activeUser->canAccessDynamicRekognisi()) {
            $submissionService = app(\App\Services\DynamicRekognisiSubmissionService::class);
            $dynQuery = \App\Models\DynamicRekognisiSubmission::query()
                ->with('formDefinition')
                ->whereHas('formDefinition', function ($q) {
                    $q->where('is_system', false)
                        ->where('is_active', true)
                        ->whereNull('archived_at');
                });

            if ($activeUser) {
                $submissionService->scopeAccessibleSubmissions($dynQuery, $activeUser);
            } elseif ($dosenIds !== null) {
                if (empty($dosenIds)) {
                    $dynQuery->whereRaw('1 = 0');
                } else {
                    $dynQuery->where(function ($sub) use ($dosenIds) {
                        $sub->whereIn('dosen_id', $dosenIds)
                            ->orWhereIn('id', function ($c) use ($dosenIds) {
                                $c->select('submission_id')
                                    ->from('dynamic_rekognisi_collaborators')
                                    ->whereIn('dosen_id', $dosenIds);
                            });
                    });
                }
            }

            foreach ($dynQuery->get() as $sub) {
                $def = $sub->formDefinition;
                if (! $def) {
                    continue;
                }

                $canDeleteDynamic = $activeUser
                    ? $submissionService->canDeleteSubmission($activeUser, $def, $sub)
                    : false;

                $items->push((object)[
                    'id' => $sub->id,
                    'dosen_id' => $sub->dosen_id,
                    'source' => 'dynamic',
                    'slug' => $def->slug,
                    'nama_dosen' => $sub->nama_dosen,
                    'kategori' => $def->name,
                    'bentuk_rekognisi' => $sub->summary_title ?: $def->name,
                    'tingkat' => '-',
                    'tahun' => $sub->event_year !== null ? (int) $sub->event_year : null,
                    'status' => $sub->status,
                    'created_at' => $sub->created_at,
                    'detail_url' => route('dynamic-rekognisi.show', ['slug' => $def->slug, 'submission' => $sub->id]),
                    'delete_url' => route('dynamic-rekognisi.destroy', ['slug' => $def->slug, 'submission' => $sub->id]),
                    'delete_method' => 'DELETE',
                    'can_delete' => $canDeleteDynamic,
                ]);
            }
        }

        return $items->sortByDesc('created_at')->values();
    }

    public function viewPageRekognisiDosen()
    {
        $user = Auth::user();
        $dosenFilter = in_array($user->role, ['admin', 'tendik'], true)
            ? null
            : ($user->role === 'penanggung_jawab' ? $user->accessibleDosenIds() : ($user->dosen ? [$user->dosen->id] : []));
        $rekognisi = self::getConsolidatedRekognisiData($dosenFilter);
        $dosen = in_array($user->role, ['admin', 'tendik'], true) ? Dosen::all() : [];
        $dynamicCategories = $user->canAccessDynamicRekognisi()
            ? \App\Services\DynamicFormService::getDropdownDynamicCategories()
            : collect();

        $filterDynamicCategories = collect();
        if ($user->canAccessDynamicRekognisi()) {
            $presentDynamicSlugs = $rekognisi
                ->filter(fn ($item) => (($item->source ?? null) === 'dynamic') && !empty($item->slug))
                ->pluck('slug')
                ->unique()
                ->values()
                ->all();

            $filterDynamicCategories = \App\Models\FormDefinition::dynamic()
                ->active()
                ->ordered()
                ->get(['id', 'name', 'slug', 'show_in_dropdown'])
                ->filter(function ($cat) use ($presentDynamicSlugs) {
                    return (bool) $cat->show_in_dropdown || in_array($cat->slug, $presentDynamicSlugs, true);
                })
                ->unique('id')
                ->values();
        }

        return view('dashboard.rekognisi-dosen.rekognisi-dosen', [
            'rekognisi' => $rekognisi,
            'dosen' => $dosen,
            'dynamicCategories' => $dynamicCategories,
            'filterDynamicCategories' => $filterDynamicCategories,
        ]);
    }

    public function searchDataRekognisiHub(Request $request)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');
        $jenis   = trim((string) $request->get('jenis', ''));
        $tingkat = trim((string) ($request->get('tingkat') ?? $request->get('level') ?? ''));

        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak']) && empty($status)) {
            $status = $keyword;
            $keyword = null;
        } elseif (\App\Support\YearOptions::isYearKeyword($keyword) && empty($tahun)) {
            $tahun = $keyword;
            $keyword = null;
        }

        $user = Auth::user();
        $dosenFilter = in_array($user->role, ['admin', 'tendik'], true)
            ? null
            : ($user->role === 'penanggung_jawab' ? $user->accessibleDosenIds() : ($user->dosen ? [$user->dosen->id] : []));
        $collection = self::getConsolidatedRekognisiData($dosenFilter);

        if ($status && $status !== 'Semua') {
            $collection = $collection->filter(function ($item) use ($status) {
                return strcasecmp($item->status, $status) === 0;
            });
        }

        if ($tahun) {
            $collection = $collection->filter(function ($item) use ($tahun) {
                return $item->tahun !== null && (string) $item->tahun === (string) $tahun;
            });
        }

        if ($jenis !== '' && strcasecmp($jenis, 'Semua') !== 0) {
            $collection = $collection->filter(function ($item) use ($jenis) {
                return strcasecmp((string) ($item->kategori ?? ''), $jenis) === 0;
            });
        }

        if ($tingkat !== '' && strcasecmp($tingkat, 'Semua') !== 0) {
            $targetNormalized = \App\Services\RekognisiLevelStatisticsService::normalizeLevel($tingkat) ?? strtolower($tingkat);
            $collection = $collection->filter(function ($item) use ($targetNormalized) {
                $itemLevel = \App\Services\RekognisiLevelStatisticsService::normalizeLevel($item->tingkat ?? null)
                    ?? strtolower(trim((string) ($item->tingkat ?? '')));
                return $itemLevel !== '' && $itemLevel === $targetNormalized;
            });
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $kw = strtolower(trim($keyword));
            $collection = $collection->filter(function ($item) use ($kw) {
                return str_contains(strtolower($item->nama_dosen ?? ''), $kw)
                    || str_contains(strtolower($item->kategori ?? ''), $kw)
                    || str_contains(strtolower($item->bentuk_rekognisi ?? ''), $kw)
                    || str_contains(strtolower($item->tingkat ?? ''), $kw)
                    || str_contains(strtolower((string) ($item->tahun ?? '')), $kw)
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

        if (!Auth::user()->canAccessSubmission($rekognisi->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('rekognisi');

        return view('dashboard.rekognisi-dosen.detail-rekognisi', [
            'rekognisi' => $rekognisi,
            'fileRekognisi' => $fileRekognisi,
            'komentarRekognisi' => $komentarRekognisi,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
            'coreFields' => DynamicFormService::getCoreFieldsMap('rekognisi'),
            'customFields' => $customFields,
            'customValues' => DynamicFormService::getValuesForEntity($rekognisi),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($rekognisi, $customFields),
        ]);
    }

    public function updateDataRekognisi(Request $request)
    {
        $auth = Auth::user();
        $rekognisi = $request->filled('id') ? Rekognisi::find($request->id) : null;

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $isLegacyWithoutTingkat = $rekognisi !== null
            && ($rekognisi->tingkat === null || trim((string) $rekognisi->tingkat) === '');

        $allowedTingkat = ['Internasional', 'Nasional', 'Regional', 'Lokal', 'Wilayah'];
        if ($rekognisi && !empty($rekognisi->tingkat) && !in_array($rekognisi->tingkat, $allowedTingkat, true)) {
            $allowedTingkat[] = $rekognisi->tingkat;
        }

        $request->validate([
            'bentuk_rekognisi' => 'required|string',
            'tahun' => self::RULE_TAHUN_REQUIRED,
            'penyelenggara' => 'nullable|string',
            'tingkat' => [
                ($isStatusVerificationOnly || $isLegacyWithoutTingkat) ? 'nullable' : 'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::in($allowedTingkat),
            ],
            'status' => 'nullable|string',
        ], [
            'tingkat.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]);

        if ($auth->role === 'dosen') {
            $dosen = $auth->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }
            $userSend = $dosen;
        } elseif ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'rekognisi', $rekognisi, $isStatusVerificationOnly);

        // Pembatasan hak akses role Tendik: Tendik hanya boleh mengajukan (status Draft -> Diajukan), tidak boleh mengedit data atau verifikasi
        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($rekognisi->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya data dengan status draft yang dapat diajukan.'], 400);
                }
                $rekognisi->status = 'Diajukan';
                $rekognisi->update();
                User::notifyVerifiers(
                    $rekognisi->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data rekognisi telah diajukan untuk diperiksa.",
                    'detail-rekognisi/' . $rekognisi->id
                );
                return response()->json(['message' => 'Data Rekognisi telah diajukan!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi rekognisi.'], 403);
            }

            if (!in_array($rekognisi->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $rekognisi->status . ' tidak dapat diedit.'], 403);
            }

            $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
            $rekognisi->tahun            = $request->tahun;
            $rekognisi->penyelenggara    = $request->penyelenggara;
            if ($request->filled('tingkat')) {
                $rekognisi->tingkat      = $request->tingkat;
            }
            $rekognisi->update();
            DynamicFormService::saveCustomValues($rekognisi, $validatedCustom, 'rekognisi');

            return response()->json(['message' => 'Data Rekognisi berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($rekognisi->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $rekognisi->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($rekognisi, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
            $rekognisi->tahun = $request->tahun;
            $rekognisi->penyelenggara = $request->penyelenggara;
            if ($request->filled('tingkat')) {
                $rekognisi->tingkat = $request->tingkat;
            }
            if ($request->status) {
                $rekognisi->status = $request->status;
            }
            $rekognisi->update();
            DynamicFormService::saveCustomValues($rekognisi, $validatedCustom, 'rekognisi');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarRekognisi::class, 'rekognisi_id', $rekognisi->id, $alasanPenolakan, $auth);
            }
        });

        $user = $rekognisi->dosen->user;

        $id = $request->id;
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $rekognisi->dosen_id,
                $senderNama,
                $senderFoto,
                "Data rekognisi telah diajukan untuk diperiksa.",
                'detail-rekognisi/' . $id
            );
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data rekognisi anda telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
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

        $allowedTingkatCreate = ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        $tingkatMessages = [
            'tingkat.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ];

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'nullable|string',
                'bentuk_rekognisi' => 'required|string',
                'tahun' => self::RULE_TAHUN_REQUIRED,
                'penyelenggara' => 'nullable|string',
                'tingkat' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkatCreate)],
            ], $tingkatMessages);

            $dosen = Dosen::findOrFail($request->dosen_id);
            $dosenId = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'bentuk_rekognisi' => 'required|string',
                'tahun' => self::RULE_TAHUN_REQUIRED,
                'penyelenggara' => 'nullable|string',
                'tingkat' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkatCreate)],
            ], $tingkatMessages);

            $dosen = $user->dosen;

            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }

            $dosenId = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'rekognisi', null, false);

        $rekognisi = new Rekognisi();
        $rekognisi->dosen_id = $dosenId;
        $rekognisi->nama_dosen = $namaDosen;
        $rekognisi->kategori = 'Rekognisi';
        $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
        $rekognisi->tahun = $request->tahun;
        $rekognisi->penyelenggara = $request->penyelenggara;
        $rekognisi->tingkat = $request->tingkat;
        $rekognisi->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $rekognisi->created_by = $user->id;
        $rekognisi->save();
        DynamicFormService::saveCustomValues($rekognisi, $validatedCustom, 'rekognisi');
        $this->simpanBukti($request, \App\Models\FileRekognisi::class, 'rekognisi_id', $rekognisi->id, 'file-rekognisi');

        if ($user->role === 'tendik') {
            \App\Services\SecurityAuditService::logTendikInput($request, $user, 'Rekognisi', $dosenId, $rekognisi->id);
        }

        return response()->json(['message' => 'Data Rekognisi berhasil ditambahkan!'], 200);
    }


    public function searchDataRekognisi(Request $request, bool $onlyRekognisi = true)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');
        $tingkat = trim((string) ($request->get('tingkat') ?? $request->get('level') ?? ''));

        // Jika keyword berupa nama status tab atau angka tahun
        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'])) {
            $status = $keyword;
            $keyword = null;
        } elseif (\App\Support\YearOptions::isYearKeyword($keyword)) {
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

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('rekognisi_id')->from('kolaborator_rekognisi')->whereIn('dosen_id', $dosenIds);
                  });
            });
        } elseif ($user->role === 'dosen') {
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

        if ($tingkat !== '' && strcasecmp($tingkat, 'Semua') !== 0) {
            $lowerTingkat = strtolower($tingkat);
            if (in_array($lowerTingkat, ['regional', 'wilayah'], true)) {
                $query->whereIn(DB::raw('LOWER(TRIM(tingkat))'), ['regional', 'wilayah']);
            } else {
                $query->whereRaw('LOWER(TRIM(tingkat)) = ?', [$lowerTingkat]);
            }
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
        $auth = Auth::user();

        try {
            DB::beginTransaction();

            $rekognisi = Rekognisi::find($id);
            if (!$rekognisi) {
                DB::rollBack();
                return response()->json(['message' => 'Data rekognisi tidak ditemukan.'], 404);
            }

            if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$rekognisi->dosen_id !== (int)($auth->dosen?->id)) {
                DB::rollBack();
                SecurityAuditService::logAccessDenied(request(), $auth, ['owner']);
                return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data rekognisi ini.'], 403);
            }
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
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data rekognisi: ' . $e->getMessage(), [
                'rekognisi_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data rekognisi. Silakan coba lagi.'], 500);
        }
    }

    public function uploadFileRekognisi(Request $request)
    {
        $request->validate([
            'namaFile' => 'required|string|max:255',
            'file' => self::RULE_FILE_BUKTI_REQUIRED,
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

        $auth = Auth::user();
        $rekognisi = Rekognisi::find($request->rekognisi_id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($rekognisi->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $user = $rekognisi->dosen?->user;
        $rekognisi_id = $request->rekognisi_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarRekognisi();
        $db_komentar->foto_profile = $senderProfile;
        $db_komentar->nama_lengkap = $senderName;
        $db_komentar->rekognisi_id = $rekognisi_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Rekognisi anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail rekognisi.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $rekognisi_id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarRekognisi($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarRekognisi::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $parent = Rekognisi::find($komentar->rekognisi_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['success' => 'Data komentar rekognisi berhasil dihapus.'], 200);
    }

    public function addKolaborasiRekognisi(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id' => 'required|exists:dosen,id',
            'rekognisi_id' => 'required|exists:rekognisi,id',
        ]);

        $dosen_id = $request->dosen_id;
        $rekognisi_id = $request->rekognisi_id;

        $rekognisi = Rekognisi::find($request->rekognisi_id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        if ($auth->role !== 'admin' && (int) $rekognisi->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorRekognisi::where('rekognisi_id', $rekognisi_id)
            ->where('dosen_id', $dosen_id)
            ->exists();
        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = new KolaboratorRekognisi();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->rekognisi_id = $rekognisi_id;
        $kolaborator->save();

        $dosen = Dosen::find($request->dosen_id);
        if (!$dosen) {
            return response()->json(['error' => 'Data dosen tidak ditemukan'], 404);
        }

        $user = $dosen->user;
        $senderName = $auth->displayName();
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Anda telah ditambahkan sebagai kolaborator rekognisi silahkan cek detail rekognisi.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $rekognisi_id,
            ]);
        }

        return response()->json(['message' => 'Kolaborasi berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiRekognisi($id)
    {
        $auth = Auth::user();
        $kolaborator = KolaboratorRekognisi::find($id);
        if (!$kolaborator) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $rekognisi = Rekognisi::find($kolaborator->rekognisi_id);
        if ($auth->role !== 'admin' && (int) ($rekognisi?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kolaborator->delete();
        return response()->json(['success' => 'Data kolaborator rekognisi berhasil dihapus.'], 200);
    }
}