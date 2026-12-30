<?php

namespace App\Http\Controllers;
use App\Models\Misi;
use App\Models\User;
use App\Models\Visi;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
class VisiMisiController extends Controller
{
    public function viewPageVisiMisi()
    {

        Gate::authorize('viewPage', User::class);
        $visi = Visi::all();
        $misi = Misi::all();
        return view('dashboard.visi-misi.page', compact('visi', 'misi'));
    }

    public function addDataVisi(Request $request)
    {
        $request->validate([
            'deskripsi' => 'required|string',
        ]);

        Visi::create([
            'deskripsi' => $request->deskripsi,
        ]);

        return response()->json(['message' => 'Visi berhasil ditambahkan.'], 200);
    }

    public function addDataMisi(Request $request)
    {
        $request->validate([
            'deskripsi' => 'required|string',
        ]);

        Misi::create([
            'deskripsi' => $request->deskripsi,
        ]);

        return response()->json(['message' => 'Misi berhasil ditambahkan.'], 200);

    }

    public function deleteVisi($id)
    {
        $visi = Visi::find($id);
        if (!$visi) {
            return response()->json(['error' => 'Data visi tidak ditemukan.'], 404);
        }

        $visi->delete();
        return response()->json(['message' => 'Data visi berhasil dihapus.'], 200);
    }

    public function deleteMisi($id)
    {
        $misi = Misi::find($id);
        if (!$misi) {
            return response()->json(['error' => 'Data misi tidak ditemukan.'], 404);
        }

        $misi->delete();
        return response()->json(['message' => 'Data misi berhasil dihapus.'], 200);
    }
}
