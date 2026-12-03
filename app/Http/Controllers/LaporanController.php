<?php

namespace App\Http\Controllers;

use App\Models\Bon;
use App\Models\Pembayaran;
use App\Models\Petani;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /** Laporan harian / mingguan / bulanan: tonase, nilai pembelian, rata-rata harga, bon. */
    public function index(Request $r)
    {
        $jenis = in_array($r->query('jenis'), ['harian', 'mingguan', 'bulanan']) ? $r->query('jenis') : 'harian';
        $acuan = Carbon::parse($r->query('tanggal', now()->toDateString()));

        [$dari, $sampai] = match ($jenis) {
            'harian' => [$acuan->copy(), $acuan->copy()],
            'mingguan' => [$acuan->copy()->startOfWeek(), $acuan->copy()->endOfWeek()],
            'bulanan' => [$acuan->copy()->startOfMonth(), $acuan->copy()->endOfMonth()],
        };
        $d1 = $dari->toDateString();
        $d2 = $sampai->toDateString();

        $nota = Pembayaran::with('tiket.petani')->where('status', 'sah')->whereBetween('tanggal', [$d1, $d2])->get();

        $total = [
            'transaksi' => $nota->count(),
            'netto' => (int) $nota->sum('netto'),
            'netto_bayar' => (int) $nota->sum('netto_bayar'),
            'potongan_kg' => (int) $nota->sum('potongan_sortasi_kg'),
            'nilai' => (int) $nota->sum('nilai_pembelian'),
            'bon' => (int) $nota->sum('potongan_bon'),
            'lain' => (int) $nota->sum('potongan_lain'),
            'dibayar' => (int) $nota->sum('total_dibayar'),
            'tunai' => (int) $nota->where('metode', 'tunai')->sum('total_dibayar'),
            'transfer' => (int) $nota->where('metode', 'transfer')->sum('total_dibayar'),
        ];
        $total['rata_harga'] = $total['netto_bayar'] > 0 ? (int) round($total['nilai'] / $total['netto_bayar']) : 0;

        $perHari = $nota->groupBy('tanggal')->map(fn ($g) => [
            'transaksi' => $g->count(), 'netto_bayar' => (int) $g->sum('netto_bayar'),
            'nilai' => (int) $g->sum('nilai_pembelian'), 'dibayar' => (int) $g->sum('total_dibayar'),
            'rata_harga' => $g->sum('netto_bayar') > 0 ? (int) round($g->sum('nilai_pembelian') / $g->sum('netto_bayar')) : 0,
        ])->sortKeys();

        $perPetani = $nota->groupBy(fn ($n) => $n->tiket->petani_id)->map(fn ($g) => [
            'nama' => $g->first()->tiket->petani->nama, 'kode' => $g->first()->tiket->petani->kode,
            'transaksi' => $g->count(), 'netto_bayar' => (int) $g->sum('netto_bayar'),
            'nilai' => (int) $g->sum('nilai_pembelian'), 'bon' => (int) $g->sum('potongan_bon'),
            'dibayar' => (int) $g->sum('total_dibayar'),
        ])->sortByDesc('nilai');

        $bonBaru = (int) Bon::where('jenis', 'pinjam')->where('status', 'disetujui')->whereDate('diproses_at', '>=', $d1)->whereDate('diproses_at', '<=', $d2)->sum('jumlah');
        $saldoBonTotal = Petani::all()->sum(fn ($p) => $p->saldoBon());

        if ($r->query('export') === 'csv') {
            return $this->csv($nota, "laporan-{$jenis}-{$d1}.csv");
        }

        return view('laporan.index', compact('jenis', 'acuan', 'd1', 'd2', 'total', 'perHari', 'perPetani', 'bonBaru', 'saldoBonTotal'));
    }

    private function csv($nota, string $nama)
    {
        return response()->streamDownload(function () use ($nota) {
            $o = fopen('php://output', 'w');
            fputcsv($o, ['Nota', 'Tanggal', 'Tiket', 'Petani', 'Netto (kg)', 'Potongan sortasi (kg)', 'Netto bayar (kg)', 'Harga/kg', 'Nilai pembelian', 'Potongan bon', 'Potongan lain', 'Total dibayar', 'Metode']);
            foreach ($nota->sortBy('urut') as $n) {
                fputcsv($o, [$n->nomor_nota, $n->tanggal, $n->tiket->nomor, $n->tiket->petani->nama, $n->netto, $n->potongan_sortasi_kg, $n->netto_bayar, $n->harga_per_kg, $n->nilai_pembelian, $n->potongan_bon, $n->potongan_lain, $n->total_dibayar, $n->metode]);
            }
            fclose($o);
        }, $nama, ['Content-Type' => 'text/csv']);
    }
}
