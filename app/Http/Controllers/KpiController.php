<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Petani;
use App\Models\TutupKasir;
use Illuminate\Http\Request;

/**
 * Indikator kinerja sesuai Tabel 7 laporan.
 * Target di sini contoh; sesuaikan setelah data baseline terkumpul.
 */
class KpiController extends Controller
{
    public function index(Request $r)
    {
        $sampai = $r->query('sampai', now()->toDateString());
        $dari = $r->query('dari', now()->subDays(29)->toDateString());

        $semua = Pembayaran::with('tiket')->whereBetween('tanggal', [$dari, $sampai])->get();
        $sah = $semua->where('status', 'sah');
        $toleransi = Pengaturan::ambil('toleransi_selisih');

        // 1. Selisih kas harian
        $tutup = TutupKasir::whereBetween('tanggal', [$dari, $sampai])->orderBy('tanggal')->get();
        $hariSelisih = $tutup->filter(fn ($t) => abs($t->selisih) > $toleransi)->count();

        // 2. Kesalahan perhitungan per 100 transaksi (nota yang dikoreksi/dibatalkan)
        $koreksi = $semua->where('status', 'batal')->count();
        $per100 = $semua->count() > 0 ? round($koreksi / $semua->count() * 100, 2) : 0;

        // 3. Waktu proses kasir: dari tara selesai sampai nota terbit
        $menit = $sah->filter(fn ($n) => $n->tiket?->tara_at)->map(fn ($n) => $n->tiket->tara_at->diffInMinutes($n->dibayar_at, false));
        $rata = $menit->count() ? round($menit->avg(), 1) : null;
        $di5 = $menit->count() ? round($menit->filter(fn ($m) => $m < 5)->count() / $menit->count() * 100, 1) : null;

        // 4. Kelengkapan nota & tiket timbang (nota sah yang punya tiket bernetto + sortasi)
        $lengkap = $sah->filter(fn ($n) => $n->tiket && $n->tiket->netto && $n->tiket->sortasi()->exists())->count();
        $kelengkapan = $sah->count() ? round($lengkap / $sah->count() * 100, 1) : null;

        // 5. Saldo bon macet
        $petani = Petani::all();
        $saldoBon = (int) $petani->sum(fn ($p) => $p->saldoBon());
        $macet = (int) $petani->sum(fn ($p) => $p->bonMacet());
        $persenMacet = $saldoBon > 0 ? round($macet / $saldoBon * 100, 1) : 0;

        return view('kpi.index', compact(
            'dari', 'sampai', 'tutup', 'toleransi', 'hariSelisih', 'koreksi', 'per100', 'rata', 'di5',
            'kelengkapan', 'sah', 'saldoBon', 'macet', 'persenMacet'
        ));
    }
}
