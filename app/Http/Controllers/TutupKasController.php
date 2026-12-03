<?php

namespace App\Http\Controllers;

use App\Models\Bon;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\TutupKasir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TutupKasController extends Controller
{
    public function index()
    {
        $hari = now()->toDateString();
        $sudah = TutupKasir::where('tanggal', $hari)->first();
        $hitung = TutupKasir::hitungHarian($hari);
        $data = TutupKasir::with(['kasir', 'peninjau'])->orderByDesc('tanggal')->paginate(20);

        return view('tutup.index', [
            'hari' => $hari,
            'sudah' => $sudah,
            'hitung' => $hitung,
            'data' => $data,
            'toleransi' => Pengaturan::ambil('toleransi_selisih'),
            'batasLaci' => Pengaturan::ambil('batas_kas_laci'),
            'adaSebelumnya' => $hitung['saldo_awal_otomatis'] !== null,
        ]);
    }

    public function store(Request $r)
    {
        $hari = now()->toDateString();
        if (TutupKasir::where('tanggal', $hari)->exists()) {
            return back()->withErrors(['kas_fisik' => 'Kasir hari ini sudah ditutup.']);
        }

        $d = $r->validate([
            'saldo_awal' => 'nullable|integer|min:0',
            'tambahan_kas' => 'nullable|integer|min:0',
            'kas_fisik' => 'required|integer|min:0',
            'setoran' => 'nullable|integer|min:0',
            'catatan' => 'nullable|string|max:200',
        ]);

        $hitung = TutupKasir::hitungHarian($hari);
        // Saldo awal otomatis dari tutup kasir sebelumnya, tidak bisa diketik ulang supaya tidak dimanipulasi.
        $saldoAwal = $hitung['saldo_awal_otomatis'] ?? (int) ($d['saldo_awal'] ?? 0);
        $tambahan = (int) ($d['tambahan_kas'] ?? 0);
        $fisik = (int) $d['kas_fisik'];
        $setoran = (int) ($d['setoran'] ?? 0);

        if ($setoran > $fisik) {
            return back()->withInput()->withErrors(['setoran' => 'Setoran tidak boleh lebih besar dari kas fisik.']);
        }

        $seharusnya = $saldoAwal + $tambahan - $hitung['tunai_keluar'] - $hitung['bon_cair'];
        $selisih = $fisik - $seharusnya;

        if (abs($selisih) > Pengaturan::ambil('toleransi_selisih') && empty($d['catatan'])) {
            return back()->withInput()->withErrors(['catatan' => 'Ada selisih kas ' . \App\Support\Fmt::rp($selisih) . ' (di atas toleransi). Wajib isi catatan penyebabnya.']);
        }

        $tutup = DB::transaction(function () use ($hari, $r, $saldoAwal, $tambahan, $hitung, $seharusnya, $fisik, $selisih, $setoran, $d) {
            $t = TutupKasir::create([
                'tanggal' => $hari, 'kasir_id' => $r->user()->id,
                'saldo_awal' => $saldoAwal, 'tambahan_kas' => $tambahan,
                'tunai_keluar' => $hitung['tunai_keluar'], 'bon_cair' => $hitung['bon_cair'],
                'kas_seharusnya' => $seharusnya, 'kas_fisik' => $fisik, 'selisih' => $selisih,
                'setoran' => $setoran, 'catatan' => $d['catatan'] ?? null, 'status' => 'menunggu_review',
            ]);

            Pembayaran::where('status', 'sah')->where('metode', 'tunai')->whereNull('tutup_kasir_id')
                ->where('tanggal', '<=', $hari)->update(['tutup_kasir_id' => $t->id]);

            // Nota transfer & nota batal ikut dikunci ke tutup kasir yang sama (tidak bisa dibatalkan lagi)
            Pembayaran::whereNull('tutup_kasir_id')->where('tanggal', '<=', $hari)->update(['tutup_kasir_id' => $t->id]);

            Bon::where('jenis', 'pinjam')->where('status', 'disetujui')->whereNull('tutup_kasir_id')
                ->whereDate('diproses_at', '<=', $hari)->update(['tutup_kasir_id' => $t->id]);

            return $t;
        });

        $pesan = 'Kasir ditutup. ' . ($selisih === 0 ? 'Kas cocok.' : 'Selisih ' . \App\Support\Fmt::rp($selisih) . ' tercatat.');
        return redirect()->route('tutup.index')->with('ok', $pesan);
    }

    public function review(Request $r, TutupKasir $tutup)
    {
        $d = $r->validate(['catatan_review' => 'nullable|string|max:200']);

        if ($tutup->status === 'direview') {
            return back()->withErrors(['catatan_review' => 'Sudah direview.']);
        }

        $tutup->update([
            'status' => 'direview', 'direview_oleh' => $r->user()->id,
            'direview_at' => now(), 'catatan_review' => $d['catatan_review'] ?? null,
        ]);

        return back()->with('ok', 'Tutup kasir ' . \App\Support\Fmt::tgl($tutup->tanggal) . ' sudah direview.');
    }
}
