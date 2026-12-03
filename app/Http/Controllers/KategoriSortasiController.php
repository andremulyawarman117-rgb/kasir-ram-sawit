<?php

namespace App\Http\Controllers;

use App\Models\KategoriSortasi;
use Illuminate\Http\Request;

class KategoriSortasiController extends Controller
{
    private function aturan(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'persen' => 'required|numeric|min:0|max:100',
            'keterangan' => 'nullable|string|max:200',
        ];
    }

    public function index()
    {
        $data = KategoriSortasi::orderByDesc('aktif')->orderBy('nama')->get();
        return view('kategori.index', compact('data'));
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->aturan());
        $d['aktif'] = true;
        KategoriSortasi::create($d);
        return back()->with('ok', 'Kategori sortasi ditambahkan.');
    }

    public function edit(KategoriSortasi $kategori)
    {
        return view('kategori.edit', compact('kategori'));
    }

    public function update(Request $r, KategoriSortasi $kategori)
    {
        $d = $r->validate($this->aturan());
        $d['aktif'] = $r->boolean('aktif');
        $kategori->update($d);
        return redirect()->route('kategori.index')->with('ok', 'Kategori diperbarui. Transaksi lama tidak berubah (besaran potongan disimpan per transaksi).');
    }
}
