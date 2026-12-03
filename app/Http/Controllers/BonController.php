<?php

namespace App\Http\Controllers;

use App\Models\Bon;
use App\Models\Pengaturan;
use App\Models\Petani;
use App\Support\RamAktif;
use Illuminate\Http\Request;

class BonController extends Controller
{
    public function index()
    {
        $menunggu = Bon::with(['petani', 'pengaju'])->where('jenis', 'pinjam')->where('status', 'menunggu')->orderBy('id')->get();
        $riwayat = Bon::with(['petani', 'pengaju', 'pemroses'])->where('jenis', 'pinjam')->where('status', '!=', 'menunggu')->latest('id')->limit(20)->get();

        $petaniBon = Petani::orderBy('nama')->get()
            ->map(fn ($p) => (object) ['p' => $p, 'saldo' => $p->saldoBon(), 'macet' => $p->bonMacet()])
            ->filter(fn ($x) => $x->saldo != 0)
            ->values();

        $petani = Petani::where('aktif', true)->orderBy('nama')->get();
        $tempo = Pengaturan::ambil('tempo_bon_hari');

        return view('bon.index', compact('menunggu', 'riwayat', 'petaniBon', 'petani', 'tempo'));
    }

    /** Kasir mengajukan bon, pemilik yang menyetujui. */
    public function store(Request $r)
    {
        $d = $r->validate([
            'petani_id' => ['required', RamAktif::exists('petani')],
            'jumlah' => 'required|integer|min:1',
            'jatuh_tempo' => 'nullable|date_format:Y-m-d|after:today',
            'keterangan' => 'nullable|string|max:150',
        ]);

        $p = Petani::findOrFail($d['petani_id']);
        $total = $p->saldoBon() + $p->bonMenunggu() + $d['jumlah'];
        if ($total > $p->batas_bon) {
            return back()->withInput()->withErrors(['jumlah' => 'Melebihi batas bon ' . $p->nama . ' (' . \App\Support\Fmt::rp($p->batas_bon) . '). Saldo + pengajuan menunggu + pengajuan baru = ' . \App\Support\Fmt::rp($total) . '.']);
        }

        Bon::create([
            'petani_id' => $p->id, 'jenis' => 'pinjam', 'jumlah' => $d['jumlah'], 'status' => 'menunggu',
            'jatuh_tempo' => $d['jatuh_tempo'] ?? now()->addDays(Pengaturan::ambil('tempo_bon_hari'))->toDateString(),
            'keterangan' => $d['keterangan'] ?? null, 'diajukan_oleh' => $r->user()->id,
        ]);

        return back()->with('ok', 'Pengajuan bon dikirim, menunggu persetujuan pemilik.');
    }

    public function proses(Request $r, Bon $bon)
    {
        $d = $r->validate(['aksi' => 'required|in:setuju,tolak']);

        if ($bon->status !== 'menunggu') {
            return back()->withErrors(['aksi' => 'Pengajuan ini sudah diproses.']);
        }

        if ($d['aksi'] === 'setuju') {
            $p = $bon->petani;
            if ($p->saldoBon() + $bon->jumlah > $p->batas_bon) {
                return back()->withErrors(['aksi' => 'Tidak bisa disetujui: akan melebihi batas bon petani.']);
            }
        }

        $bon->update([
            'status' => $d['aksi'] === 'setuju' ? 'disetujui' : 'ditolak',
            'diproses_oleh' => $r->user()->id,
            'diproses_at' => now(),
        ]);

        return back()->with('ok', $d['aksi'] === 'setuju' ? 'Bon disetujui. Kasir bisa menyerahkan uangnya.' : 'Pengajuan bon ditolak.');
    }
}
