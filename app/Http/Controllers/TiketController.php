<?php

namespace App\Http\Controllers;

use App\Models\HargaHarian;
use App\Models\Kendaraan;
use App\Models\Petani;
use App\Models\TiketTimbang;
use App\Services\Kalkulator;
use App\Support\RamAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TiketController extends Controller
{
    public function index(Request $r)
    {
        $tgl = $r->query('tanggal', now()->toDateString());
        $status = $r->query('status');

        $data = TiketTimbang::with(['petani', 'kendaraan'])
            ->where('tanggal', $tgl)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return view('tiket.index', compact('data', 'tgl', 'status'));
    }

    public function create()
    {
        $hari = now()->toDateString();
        // Kontrol: harga harus ditetapkan & dikunci pemilik sebelum transaksi pertama
        if (!HargaHarian::terkunciUntuk($hari)) {
            return redirect()->route('tiket.index')->withErrors(['harga' => 'Harga hari ini belum ditetapkan dan dikunci pemilik. Tiket timbang belum bisa dibuat.']);
        }

        $petani = Petani::where('aktif', true)->orderBy('nama')->get();
        $kendaraan = Kendaraan::orderBy('plat')->get();
        return view('tiket.create', compact('petani', 'kendaraan'));
    }

    public function store(Request $r)
    {
        $hari = now()->toDateString();
        if (!HargaHarian::terkunciUntuk($hari)) {
            return redirect()->route('tiket.index')->withErrors(['harga' => 'Harga hari ini belum dikunci pemilik.']);
        }

        $d = $r->validate([
            'petani_id' => ['required', RamAktif::exists('petani')],
            'kendaraan_id' => ['nullable', RamAktif::exists('kendaraan')],
            'bruto' => 'required|integer|min:1|max:100000',
            'catatan' => 'nullable|string|max:200',
        ]);

        $tiket = DB::transaction(function () use ($d, $r, $hari) {
            return TiketTimbang::create($d + [
                'nomor' => TiketTimbang::buatNomor($hari),
                'tanggal' => $hari,
                'status' => 'menunggu_tara',
                'operator_id' => $r->user()->id,
            ]);
        });

        return redirect()->route('tiket.edit', $tiket)->with('ok', "Tiket {$tiket->nomor} dibuat. Setelah bongkar muatan, isi berat tara (truk kosong).");
    }

    public function show(TiketTimbang $tiket)
    {
        $tiket->load(['petani', 'kendaraan', 'operator', 'sortasi.items', 'sortasi.petugas', 'pembayarans.kasir']);
        return view('tiket.show', compact('tiket'));
    }

    /** Form input / koreksi berat timbang (bruto & tara). */
    public function edit(Request $r, TiketTimbang $tiket)
    {
        $this->pastikanBolehUbah($r, $tiket);
        $tiket->load(['petani', 'kendaraan']);
        return view('tiket.edit', compact('tiket'));
    }

    public function update(Request $r, TiketTimbang $tiket)
    {
        $this->pastikanBolehUbah($r, $tiket);

        $d = $r->validate([
            'bruto' => 'required|integer|min:1|max:100000',
            'tara' => 'nullable|integer|min:1|max:100000',
            'catatan' => 'nullable|string|max:200',
        ]);

        $tara = $d['tara'] ?? null;
        if ($tara !== null && $tara >= $d['bruto']) {
            return back()->withInput()->withErrors(['tara' => 'Tara harus lebih kecil dari bruto (truk kosong lebih ringan dari truk bermuatan).']);
        }

        $upd = ['bruto' => $d['bruto'], 'tara' => $tara, 'catatan' => $d['catatan'] ?? null];

        if ($tara !== null) {
            $upd['netto'] = Kalkulator::netto($d['bruto'], $tara);
            if (!$tiket->tara_at) $upd['tara_at'] = now();
            if ($tiket->status === 'menunggu_tara') $upd['status'] = 'menunggu_sortasi';
        } else {
            $upd['netto'] = null;
            $upd['tara_at'] = null;
            if ($tiket->status === 'menunggu_sortasi') $upd['status'] = 'menunggu_tara';
        }

        $tiket->update($upd);

        $pesan = $tara !== null ? 'Berat tersimpan. Netto: ' . \App\Support\Fmt::kg($upd['netto']) . '. Tiket lanjut ke sortasi.' : 'Bruto tersimpan, tara masih kosong.';
        return redirect()->route('tiket.show', $tiket)->with('ok', $pesan);
    }

    public function batal(Request $r, TiketTimbang $tiket)
    {
        $d = $r->validate(['alasan' => 'required|string|min:5|max:200']);

        $boleh = $r->user()->hasRole('owner')
            ? in_array($tiket->status, ['menunggu_tara', 'menunggu_sortasi', 'menunggu_bayar'])
            : in_array($tiket->status, ['menunggu_tara', 'menunggu_sortasi']);
        abort_unless($boleh, 403, 'Tiket ini sudah tidak bisa dibatalkan.');

        $tiket->update(['status' => 'batal', 'alasan_batal' => $d['alasan']]);
        return redirect()->route('tiket.show', $tiket)->with('ok', 'Tiket dibatalkan.');
    }

    private function pastikanBolehUbah(Request $r, TiketTimbang $tiket): void
    {
        $u = $r->user();
        $boleh = in_array($tiket->status, ['menunggu_tara', 'menunggu_sortasi'])
            || ($u->hasRole('owner') && $tiket->status === 'menunggu_bayar');
        abort_unless($boleh, 403, 'Data timbang tidak bisa diubah lagi (tiket sudah dibayar / dibatalkan).');
    }
}
