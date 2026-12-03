<?php

namespace App\Http\Controllers;

use App\Models\Bon;
use App\Models\HargaHarian;
use App\Models\Pembayaran;
use App\Models\TiketTimbang;
use App\Models\TutupKasir;
use App\Services\Kalkulator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    public function index()
    {
        $antrian = TiketTimbang::with(['petani', 'sortasi'])->where('status', 'menunggu_bayar')->orderBy('id')->get();
        $terakhir = Pembayaran::with('tiket.petani')->where('status', 'sah')->latest('id')->limit(10)->get();
        $sudahTutup = TutupKasir::where('tanggal', now()->toDateString())->exists();
        return view('kasir.index', compact('antrian', 'terakhir', 'sudahTutup'));
    }

    public function form(TiketTimbang $tiket)
    {
        abort_unless($tiket->status === 'menunggu_bayar', 403, 'Tiket ini tidak sedang menunggu pembayaran.');

        $harga = HargaHarian::terkunciUntuk($tiket->tanggal);
        $tiket->load(['petani', 'kendaraan', 'sortasi.items']);

        return view('kasir.form', [
            'tiket' => $tiket,
            'harga' => $harga,
            'saldoBon' => $tiket->petani->saldoBon(),
            'persen' => $tiket->sortasi?->total_persen ?? 0,
        ]);
    }

    public function store(Request $r, TiketTimbang $tiket)
    {
        abort_unless($tiket->status === 'menunggu_bayar', 403, 'Tiket ini tidak sedang menunggu pembayaran.');

        $hari = now()->toDateString();
        if (TutupKasir::where('tanggal', $hari)->exists()) {
            return back()->withErrors(['metode' => 'Kasir hari ini sudah ditutup. Transaksi baru tidak bisa dibuat.']);
        }

        $harga = HargaHarian::terkunciUntuk($tiket->tanggal);
        if (!$harga) {
            return back()->withErrors(['metode' => 'Harga untuk tanggal tiket belum dikunci pemilik.']);
        }

        $d = $r->validate([
            'potongan_bon' => 'nullable|integer|min:0',
            'potongan_lain' => 'nullable|integer|min:0',
            'ket_potongan_lain' => 'nullable|string|max:150',
            'metode' => 'required|in:tunai,transfer',
            'bukti_transfer' => 'nullable|string|max:100',
        ]);

        $potBon = (int) ($d['potongan_bon'] ?? 0);
        $potLain = (int) ($d['potongan_lain'] ?? 0);

        if ($potLain > 0 && empty($d['ket_potongan_lain'])) {
            return back()->withInput()->withErrors(['ket_potongan_lain' => 'Isi keterangan untuk potongan lain (ongkos, pupuk, dll.).']);
        }
        if ($d['metode'] === 'transfer' && empty($d['bukti_transfer'])) {
            return back()->withInput()->withErrors(['bukti_transfer' => 'Isi nomor referensi / bukti transfer.']);
        }

        $tiket->load(['petani', 'sortasi']);
        $saldo = $tiket->petani->saldoBon();
        if ($potBon > $saldo) {
            return back()->withInput()->withErrors(['potongan_bon' => 'Potongan bon melebihi saldo bon petani (' . \App\Support\Fmt::rp($saldo) . ').']);
        }

        // Semua angka dihitung ulang di server, angka dari browser hanya preview.
        $hit = Kalkulator::hitung((int) $tiket->netto, $tiket->sortasi?->total_persen ?? 0, (int) $harga->harga_per_kg, $potBon, $potLain);

        if ($hit['total_dibayar'] < 0) {
            return back()->withInput()->withErrors(['potongan_bon' => 'Total potongan melebihi nilai pembelian. Kurangi potongan.']);
        }

        $nota = DB::transaction(function () use ($tiket, $hit, $d, $r, $hari) {
            $urut = Pembayaran::urutBerikut();

            $p = Pembayaran::create([
                'urut' => $urut,
                'nomor_nota' => Pembayaran::formatNomor($urut),
                'tiket_timbang_id' => $tiket->id,
                'kasir_id' => $r->user()->id,
                'tanggal' => $hari,
                'harga_per_kg' => $hit['harga_per_kg'],
                'netto' => $hit['netto'],
                'persen_sortasi' => $hit['persen_sortasi'],
                'potongan_sortasi_kg' => $hit['potongan_sortasi_kg'],
                'netto_bayar' => $hit['netto_bayar'],
                'nilai_pembelian' => $hit['nilai_pembelian'],
                'potongan_bon' => $hit['potongan_bon'],
                'potongan_lain' => $hit['potongan_lain'],
                'ket_potongan_lain' => $d['ket_potongan_lain'] ?? null,
                'total_dibayar' => $hit['total_dibayar'],
                'metode' => $d['metode'],
                'bukti_transfer' => $d['metode'] === 'transfer' ? $d['bukti_transfer'] : null,
                'status' => 'sah',
                'dibayar_at' => now(),
            ]);

            if ($hit['potongan_bon'] > 0) {
                Bon::create([
                    'petani_id' => $tiket->petani_id, 'jenis' => 'potong', 'jumlah' => $hit['potongan_bon'],
                    'status' => 'disetujui', 'pembayaran_id' => $p->id, 'keterangan' => "Potong bon nota {$p->nomor_nota}",
                    'diajukan_oleh' => $r->user()->id, 'diproses_oleh' => $r->user()->id, 'diproses_at' => now(),
                ]);
            }

            $tiket->update(['status' => 'lunas']);
            return $p;
        });

        return redirect()->route('nota.show', $nota)->with('ok', "Pembayaran tercatat. Nota {$nota->nomor_nota}.");
    }
}
