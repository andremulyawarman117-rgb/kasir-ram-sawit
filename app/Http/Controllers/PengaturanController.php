<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        $nilai = [];
        foreach (array_keys(Pengaturan::DEFAULT) as $k) {
            $nilai[$k] = Pengaturan::ambil($k);
        }
        return view('pengaturan.index', compact('nilai'));
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'toleransi_selisih' => 'required|integer|min:0',
            'batas_kas_laci' => 'required|integer|min:0',
            'batas_bon_default' => 'required|integer|min:0',
            'tempo_bon_hari' => 'required|integer|min:1|max:365',
        ]);
        foreach ($d as $k => $v) {
            Pengaturan::simpan($k, (int) $v);
        }
        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
