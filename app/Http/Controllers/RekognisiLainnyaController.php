<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\RekognisiLainnya;
use App\Models\KomentarRekognisiLainnya;
use App\Models\KolaboratorRekognisiLainnya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Exports\RekognisiLainnyaExport;
use Maatwebsite\Excel\Facades\Excel;

class RekognisiLainnyaController extends Controller
{
    /* ═══════════════════════════════════════════════════════
     |  INDEX — Daftar Rekognisi Lainnya
     ═══════════════════════════════════════════════════════ */
    public function index()
    {
        $dosen = [];

        if (Auth::user()->role === 'admin') {
            $rekognisiLainnya = RekognisiLainnya::orderByDesc('created_at')->get();
            $dosen            = Dosen::all();
        } else {
            $dosenId          = Auth::user()->dosen?->id;
            $rekognisiLainnya = $dosenId
                ? RekognisiLainnya::where('dosen_id', $dosenId)->orderByDesc('created_at')->get()
                : collect();
        }

        return view('dashboard.rekognisi lainnya-dosen.rekognisi-lainnya', [
            'rekognisiLainnya' => $rekognisiLainnya,
            'dosen'            => $dosen,
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  SHOW — Detail
     ═══════════════════════════════════════════════════════ */
    public function show($id)
    {
        $rekognisiLainnya = RekognisiLainnya::with('dosen')->findOrFail($id);

        $komentar = KomentarRekognisiLainnya::where('rekognisi_lainnya_id', $id)
            ->orderBy('created_at')
            ->get();

        $kolaborator = KolaboratorRekognisiLainnya::where('rekognisi_lainnya_id', $id)
            ->join('dosen', 'kolaborator_rekognisi_lainnyas.dosen_id', '=', 'dosen.id')
            ->select('kolaborator_rekognisi_lainnyas.*', 'dosen.nama_lengkap', 'dosen.foto_profile')
            ->get();

        $dosen = Dosen::all();

        return view('dashboard.rekognisi lainnya-dosen.detail-rekognisi-lainnya', [
            'rekognisiLainnya' => $rekognisiLainnya,
            'komentar'         => $komentar,
            'kolaborator'      => $kolaborator,
            'dosen'            => $dosen,
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  STORE — Simpan data baru
     ═══════════════════════════════════════════════════════ */
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $request->validate([
                'dosen_id'                => 'required|exists:dosen,id',
                'nama_dosen'              => 'required|string',
                'judul_rekognisi'         => 'required|string',
                'tahun_rekognisi'         => 'required|integer|min:2000|max:2030',
                'tingkat_rekognisi'       => 'nullable|string|max:255',
                'penyelenggara_rekognisi' => 'nullable|string|max:255',
                'bukti_rekognisi'         => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            ]);
            $dosenId   = $request->dosen_id;
            $namaDosen = $request->nama_dosen;

        } elseif ($user->role === 'dosen') {
            $request->validate([
                'judul_rekognisi'         => 'required|string',
                'tahun_rekognisi'         => 'required|integer|min:2000|max:2030',
                'tingkat_rekognisi'       => 'nullable|string|max:255',
                'penyelenggara_rekognisi' => 'nullable|string|max:255',
                'bukti_rekognisi'         => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            ]);
            $dosen = $user->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Profil dosen belum lengkap.'], 400);
            }
            $dosenId   = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_rekognisi')) {
            $buktiPath = $request->file('bukti_rekognisi')->store('bukti_rekognisi_lainnya', 'public');
        }

        $data = RekognisiLainnya::create([
            'dosen_id'                => $dosenId,
            'nama_dosen'              => $namaDosen,
            'judul_rekognisi'         => $request->judul_rekognisi,
            'tahun_rekognisi'         => $request->tahun_rekognisi,
            'tingkat_rekognisi'       => $request->tingkat_rekognisi,
            'penyelenggara_rekognisi' => $request->penyelenggara_rekognisi,
            'bukti_rekognisi'         => $buktiPath,
            'status'                  => 'Draft',
        ]);

        return response()->json(['message' => 'Data Rekognisi Lainnya berhasil ditambahkan!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPDATE — Ubah data & status
     ═══════════════════════════════════════════════════════ */
    public function update(Request $request, $id)
    {
        $request->validate([
            'judul_rekognisi'         => 'required|string',
            'tahun_rekognisi'         => 'required|integer|min:2000|max:2030',
            'tingkat_rekognisi'       => 'nullable|string|max:255',
            'penyelenggara_rekognisi' => 'nullable|string|max:255',
            'status'                  => 'required|string',
            'bukti_rekognisi'         => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $data   = RekognisiLainnya::findOrFail($id);
        $fields = [
            'judul_rekognisi'         => $request->judul_rekognisi,
            'tahun_rekognisi'         => $request->tahun_rekognisi,
            'tingkat_rekognisi'       => $request->tingkat_rekognisi,
            'penyelenggara_rekognisi' => $request->penyelenggara_rekognisi,
            'status'                  => $request->status,
        ];

        if ($request->hasFile('bukti_rekognisi')) {
            if ($data->bukti_rekognisi && Storage::disk('public')->exists($data->bukti_rekognisi)) {
                Storage::disk('public')->delete($data->bukti_rekognisi);
            }
            $fields['bukti_rekognisi'] = $request->file('bukti_rekognisi')
                ->store('bukti_rekognisi_lainnya', 'public');
        }

        $data->update($fields);

        return response()->json(['message' => 'Data berhasil diubah!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  DESTROY — Hapus data
     ═══════════════════════════════════════════════════════ */
    public function destroy($id)
    {
        $data = RekognisiLainnya::findOrFail($id);

        if ($data->bukti_rekognisi && Storage::disk('public')->exists($data->bukti_rekognisi)) {
            Storage::disk('public')->delete($data->bukti_rekognisi);
        }

        $data->delete();

        return response()->json(['message' => 'Data berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  SEARCH
     ═══════════════════════════════════════════════════════ */
    public function search(Request $request)
    {
        $keyword = $request->keyword;
        $user    = Auth::user();
        $query   = RekognisiLainnya::query();

        if ($user->role !== 'admin') {
            $dosenId = $user->dosen?->id;
            if (!$dosenId) return response()->json([]);
            $query->where('dosen_id', $dosenId);
        }

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen',              'like', "%{$keyword}%")
                  ->orWhere('judul_rekognisi',        'like', "%{$keyword}%")
                  ->orWhere('tingkat_rekognisi',      'like', "%{$keyword}%")
                  ->orWhere('penyelenggara_rekognisi','like', "%{$keyword}%")
                  ->orWhere('tahun_rekognisi',        'like', "%{$keyword}%")
                  ->orWhere('status',                 'like', "%{$keyword}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    /* ═══════════════════════════════════════════════════════
     |  KOMENTAR
     ═══════════════════════════════════════════════════════ */
    public function addKomentar(Request $request, $id)
    {
        $request->validate(['komentar' => 'required|string']);

        $user = Auth::user();

        KomentarRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $id,
            'komentar'             => $request->komentar,
            'nama_lengkap'         => $user->nama_lengkap ?? $user->name,
            'foto_profile'         => $user->foto_profile ?? 'assets/img/default-avatar.png',
        ]);

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentar($komentarId)
    {
        $komentar = KomentarRekognisiLainnya::findOrFail($komentarId);
        $komentar->delete();

        return response()->json(['message' => 'Komentar berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  KOLABORASI
     ═══════════════════════════════════════════════════════ */
    public function addKolaborasi(Request $request, $id)
    {
        $request->validate(['dosen_id' => 'required|exists:dosen,id']);

        // Cegah duplikat
        $sudahAda = KolaboratorRekognisiLainnya::where('rekognisi_lainnya_id', $id)
            ->where('dosen_id', $request->dosen_id)
            ->exists();

        if ($sudahAda) {
            return response()->json(['message' => 'Dosen sudah menjadi kolaborator.'], 409);
        }

        KolaboratorRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $id,
            'dosen_id'             => $request->dosen_id,
        ]);

        return response()->json(['message' => 'Kolaborator berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasi($kolaborasiId)
    {
        $kol = KolaboratorRekognisiLainnya::findOrFail($kolaborasiId);
        $kol->delete();

        return response()->json(['message' => 'Kolaborator berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  EXPORT EXCEL
     ═══════════════════════════════════════════════════════ */
    public function exportExcel()
    {
        return Excel::download(new RekognisiLainnyaExport, 'data-rekognisi-lainnya.xlsx');
    }
}
