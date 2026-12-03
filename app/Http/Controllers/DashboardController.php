<?php

namespace App\Http\Controllers;

use App\Models\Bon;
use App\Models\HargaHarian;
use App\Models\Pembayaran;
use App\Models\TiketTimbang;
use App\Models\TutupKasir;

class DashboardController extends Controller
{
    public function index()
    {
        $hari = now()->toDateString();

        $harga = HargaHarian::where('tanggal', $hari)->first();
        $status = TiketTimbang::where('tanggal', $hari)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $notaHariIni = Pembayaran::where('tanggal', $hari)->where('status', 'sah');

        $ringkas = [
            'transaksi' => (clone $notaHariIni)->count(),
            'tonase' => (int) (clone $notaHariIni)->sum('netto_bayar'),
            'nilai' => (int) (clone $notaHariIni)->sum('nilai_pembelian'),
            'dibayar' => (int) (clone $notaHariIni)->sum('total_dibayar'),
        ];

        $sudahTutup = TutupKasir::where('tanggal', $hari)->exists();

        // Peringatan: ada transaksi hari sebelumnya yang belum masuk tutup kasir
        $belumTutup = Pembayaran::where('status', 'sah')->whereNull('tutup_kasir_id')
            ->where('tanggal', '<', $hari)->count();

        $bonMenunggu = Bon::where('jenis', 'pinjam')->where('status', 'menunggu')->count();
        $reviewMenunggu = TutupKasir::where('status', 'menunggu_review')->count();

        return view('dashboard', compact('hari', 'harga', 'status', 'ringkas', 'sudahTutup', 'belumTutup', 'bonMenunggu', 'reviewMenunggu'));
    }
}
