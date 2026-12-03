<?php

namespace App\Http\Controllers;

use App\Models\KategoriSortasi;
use App\Models\Sortasi;
use App\Models\TiketTimbang;
use App\Support\RamAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SortasiController extends Controller
{
    public function index()
    {
        $antrian = TiketTimbang::with(['petani', 'kendaraan'])->where('status', 'menunggu_sortasi')->orderBy('id')->get();
        $siap = TiketTimbang::with(['petani', 'sortasi'])->where('status', 'menunggu_bayar')->orderByDesc('id')->limit(15)->get();
        return view('sortasi.index', compact('antrian', 'siap'));
    }

    public function form(TiketTimbang $tiket)
    {
        $this->pastikanBisa($tiket);
        $tiket->load(['petani', 'kendaraan', 'sortasi.items']);
        $kategori = KategoriSortasi::where('aktif', true)->orderBy('nama')->get();
        $terpilih = $tiket->sortasi ? $tiket->sortasi->items->pluck('kategori_sortasi_id')->all() : [];
        return view('sortasi.form', compact('tiket', 'kategori', 'terpilih'));
    }

    public function store(Request $r, TiketTimbang $tiket)
    {
        $this->pastikanBisa($tiket);

        $d = $r->validate([
            'kategori' => 'nullable|array',
            'kategori.*' => ['integer', RamAktif::exists('kategori_sortasi')],
            'catatan' => 'nullable|string|max:200',
        ]);

        $pilih = KategoriSortasi::where('aktif', true)->whereIn('id', $d['kategori'] ?? [])->get();
        $total = (float) $pilih->sum('persen');

        if ($total > 100) {
            return back()->withInput()->withErrors(['kategori' => 'Total potongan melebihi 100%. Cek lagi kategori yang dipilih.']);
        }

        DB::transaction(function () use ($tiket, $pilih, $total, $d, $r) {
            $s = Sortasi::updateOrCreate(
                ['tiket_timbang_id' => $tiket->id],
                ['petugas_id' => $r->user()->id, 'total_persen' => $total, 'catatan' => $d['catatan'] ?? null]
            );
            $s->items()->delete();
            foreach ($pilih as $k) {
                $s->items()->create(['kategori_sortasi_id' => $k->id, 'nama' => $k->nama, 'persen' => $k->persen]);
            }
            $tiket->update(['status' => 'menunggu_bayar']);
        });

        return redirect()->route('sortasi.index')->with('ok', "Sortasi {$tiket->nomor} tersimpan (potongan {$total}%). Tiket siap dibayar kasir.");
    }

    private function pastikanBisa(TiketTimbang $tiket): void
    {
        abort_unless(in_array($tiket->status, ['menunggu_sortasi', 'menunggu_bayar']), 403,
            'Tiket ini belum siap disortasi (tara belum diisi) atau sudah dibayar/dibatalkan.');
    }
}
