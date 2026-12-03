<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Petani;
use App\Support\RamAktif;
use Illuminate\Http\Request;

class KendaraanController extends Controller
{
    public function index()
    {
        $data = Kendaraan::with('petani')->orderBy('plat')->paginate(25);
        $petani = Petani::where('aktif', true)->orderBy('nama')->get();
        return view('kendaraan.index', compact('data', 'petani'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'plat' => ['required', 'string', 'max:20', RamAktif::unique('kendaraan', 'plat')],
            'jenis' => 'nullable|string|max:50',
            'petani_id' => ['nullable', RamAktif::exists('petani')],
        ]);
        $d['plat'] = strtoupper(trim($d['plat']));
        Kendaraan::create($d);
        return back()->with('ok', 'Kendaraan disimpan.');
    }

    public function destroy(Kendaraan $kendaraan)
    {
        $kendaraan->delete();
        return back()->with('ok', 'Kendaraan dihapus.');
    }
}
