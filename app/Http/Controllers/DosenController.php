<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DosenController extends Controller
{
    public function viewManageDosen()
    {
        // Gate::authorize('viewPage', User::class);

        $dosen = Dosen::with('user')->get();
        return view('dashboard.kelola-dosen.dosen', compact('dosen'));
    }

    public function detailDataDosen($id, Dosen $dosen)
    {
        // Gate::authorize('viewPage', User::class);

        $dosen = Dosen::with('user')->where('id', $id)->first();
        return view('dashboard.kelola-dosen.detail-dosen', ['dosen' => $dosen]);
    }

    public function updateDataDosen(Request $request)
    {
        $user = Auth::user();

        $id = $request->id;
        $dosen = Dosen::where('id', $id)->first();

        if (!$dosen) {
            return response()->json(['message' => 'Data dosen tidak ditemukan!'], 404);
        }

        // Hak akses: Admin boleh mengedit siapa saja, Dosen hanya boleh mengedit profil miliknya sendiri, Tendik dilarang
        if ($user->role === 'tendik') {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'dosen']);
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah data dosen.'], 403);
        }

        if ($user->role !== 'admin' && (int) ($user->dosen?->id) !== (int) $dosen->id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah data profil ini.'], 403);
        }

        // Dukung baik namaLengkap maupun nama_lengkap
        if (!$request->has('namaLengkap') && $request->has('nama_lengkap')) {
            $request->merge(['namaLengkap' => $request->input('nama_lengkap')]);
        }

        $validator = Validator::make($request->all(), [
            'namaLengkap' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL\s.,\'\-]+$/u',
            ],
            'nip' => [
                'nullable',
                'string',
                'regex:/^[0-9]+$/',
                'min:8',
                'max:25',
                Rule::unique('dosen', 'nip')->ignore($dosen->id),
            ],
        ], [
            'namaLengkap.required' => 'Nama lengkap wajib diisi.',
            'namaLengkap.string' => 'Nama lengkap harus berupa teks.',
            'namaLengkap.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'namaLengkap.regex' => 'Format nama lengkap tidak valid. Hanya boleh mengandung huruf, spasi, titik, koma, tanda hubung, dan apostrof.',
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'nip.min' => 'NIP minimal 8 angka.',
            'nip.max' => 'NIP maksimal 25 angka.',
            'nip.unique' => 'NIP tersebut telah terdaftar.',
        ]);

        if ($validator->fails()) {
            if ($validator->errors()->has('email')) {
                return response()->json(['message' => 'Email sudah digunakan!'], 422);
            }
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('foto')) {
            if ($dosen->foto_profile && file_exists(public_path($dosen->foto_profile))) {
                @unlink(public_path($dosen->foto_profile));
            }

            $image = $request->file('foto');
            $cleanName = preg_replace('/[^A-Za-z0-9\-_]/', '_', $dosen->nama_lengkap);
            $imageName = time() . '_' . $cleanName . '.' . $image->getClientOriginalExtension();
            $destinationDir = public_path('storage/images/profiles');
            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0777, true);
            }
            $image->move($destinationDir, $imageName);

            $dosen->foto_profile = 'storage/images/profiles/' . $imageName;
        }

        // NIP hanya boleh diubah Admin
        if ($user->role === 'admin' && $request->nip !== null) {
            $dosen->nip = $request->nip;
        }

        $dosen->nama_lengkap = $request->namaLengkap;

        $dosen->fakultas = $request->fakultas;
        $dosen->prodi = $request->prodi;
        $dosen->no_telepon = $request->nomerTelpon;

        $dosen->update();

        // Admin dapat mengubah peran dosen menjadi Penanggung Jawab ('penanggung_jawab') atau kembali ke 'dosen'
        if ($user->role === 'admin' && $request->filled('role') && in_array($request->role, ['dosen', 'penanggung_jawab'], true)) {
            if ($dosen->user) {
                $oldRole = $dosen->user->role;
                if ($oldRole !== $request->role) {
                    $dosen->user->role = $request->role;
                    $dosen->user->save();
                    SecurityAuditService::logRoleChange($request, $user, $dosen->user, $oldRole, $request->role);
                }
            }
        }

        return response()->json(['msg' => 'Data profil berhasil diubah.'], 200);

    }

    public function deleteFotoDosen(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'tendik' || ($user->role !== 'admin' && $user->dosen?->id != $request->id)) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'dosen']);
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk menghapus foto profil ini.'], 403);
        }

        if ($user->role === 'admin' && $request->boolean('is_self_profile')) {
            $profil = $user->admin;
        } else {
            $profil = Dosen::where('id', $request->id)->first();
        }

        if (!$profil) {
            return response()->json(['message' => 'Data profil tidak ditemukan!'], 404);
        }

        if (!empty($profil->foto_profile) && $profil->foto_profile !== 'assets/images/profile.jpeg') {
            $fullPath = public_path($profil->foto_profile);
            if (file_exists($fullPath) && is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $profil->foto_profile = '';
        $profil->save();

        return response()->json(['msg' => 'Foto profil berhasil dihapus.'], 200);
    }

    public function addDataDosen(Request $request)
    {
        // Dukung baik namaLengkap maupun nama_lengkap
        if (!$request->has('namaLengkap') && $request->has('nama_lengkap')) {
            $request->merge(['namaLengkap' => $request->input('nama_lengkap')]);
        }

        $request->validate([
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'namaLengkap' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL\s.,\'\-]+$/u',
            ],
            'nip' => [
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'min:8',
                'max:25',
                'unique:dosen,nip',
            ],
            'fakultas' => 'required',
            'prodi' => 'required',
            'no_telepon' => 'nullable|string',
            'foto_profile' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'namaLengkap.required' => 'Nama lengkap wajib diisi.',
            'namaLengkap.string' => 'Nama lengkap harus berupa teks.',
            'namaLengkap.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'namaLengkap.regex' => 'Format nama lengkap tidak valid. Hanya boleh mengandung huruf, spasi, titik, koma, tanda hubung, dan apostrof.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'nip.min' => 'NIP minimal 8 angka.',
            'nip.max' => 'NIP maksimal 25 angka.',
            'nip.unique' => 'NIP tersebut telah terdaftar.',
        ]);

        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => "dosen",
        ]);

        Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $request->namaLengkap,
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
            'nip' => $request->nip,
            'fakultas' => $request->fakultas,
            'prodi' => $request->prodi,
            'no_telepon' => $request->nomerTelepon ?? $request->no_telepon,
        ]);

        return response()->json(['message' => 'Registrasi berhasil.'], 200);
    }

    public function searchDataDosen(Request $request)
    {
        $keyword = $request->get('keyword');

        $query = Dosen::query();

        if ($keyword !== null && trim($keyword) !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('nip', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('fakultas', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('prodi', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('no_telepon', 'LIKE', '%' . $keyword . '%');
            });
        }

        return response()->json($query->get());
    }

    public function downloadDataDosen()
    {
        $data = Dosen::all();

        $fileName = 'data_dosen.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Nama Lengkap', 'NIP', 'Fakultas', 'Prodi', 'Nomer Telepon'];

        $callback = function () use ($data, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($data as $row) {
                fputcsv($file, [
                    $row->nama_lengkap,
                    $row->nip,
                    $row->fakultas,
                    $row->prodi,
                    $row->no_telepon,
                ]);
            }
            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    public function deleteDataDosen($id)
    {
        try {
            DB::beginTransaction();

            $dosen = Dosen::where('user_id', $id)->orWhere('id', $id)->first();
            $userId = $dosen?->user_id ?? $id;

            if ($dosen) {
                $dosen->delete();
            } else {
                Dosen::where('user_id', $id)->delete();
            }

            User::where('id', $userId)->delete();

            DB::commit();
            return response()->json(['message' => 'Data dosen berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data dosen: ' . $e->getMessage(), [
                'user_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data dosen. Silakan coba lagi.'], 500);
        }
    }

    public function readNotifikasi(Request $request)
    {
        $request->validate([
            'id' => 'required|string',
        ]);

        $notifikasi = Notifikasi::find($request->id);
        if (!$notifikasi) {
            return response()->json(['error' => 'Notifikasi tidak ditemukan'], 404);
        }

        $notifikasi->status = "read";
        $notifikasi->update();

        return response()->json(['message' => 'Notifikasi telah dibaca!'], 200);
    }

}