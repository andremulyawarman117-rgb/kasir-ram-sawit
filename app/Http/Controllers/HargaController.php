<?php

namespace App\Http\Controllers;

use App\Models\HargaHarian;
use App\Models\HargaRiwayat;
use App\Models\Pembayaran;
use Illuminate\Http\Request;

class HargaController extends Controller
{
    public function index()
    {
        $data = HargaHarian::with('penetap')->orderByDesc('tanggal')->limit(31)->get();
        $riwayat = HargaRiwayat::with('user')->latest('id')->limit(30)->get();
        $hariIni = $data->firstWhere('tanggal', now()->toDateString());
        return view('harga.index', compact('data', 'riwayat', 'hariIni'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:today',
            'harga_per_kg' => 'required|integer|min:1|max:100000',
        ]);

        $h = HargaHarian::where('tanggal', $d['tanggal'])->first();
        if ($h && $h->terkunci) {
            return back()->withErrors(['harga_per_kg' => 'Harga tanggal ini sudah dikunci. Buka kunci dulu (dengan alasan) kalau mau mengubah.']);
        }

        $lama = $h?->harga_per_kg;
        $kunci = $r->boolean('kunci', true);

        if (!$h) {
            $h = new HargaHarian(['tanggal' => $d['tanggal']]);
        }
        $h->harga_per_kg = $d['harga_per_kg'];
        $h->ditetapkan_oleh = $r->user()->id;
        if ($kunci) {
            $h->terkunci = true;
            $h->dikunci_oleh = $r->user()->id;
            $h->dikunci_at = now();
        }
        $h->save();

        HargaRiwayat::create([
            'tanggal' => $d['tanggal'], 'aksi' => $lama === null ? 'tetapkan' : 'ubah',
            'harga_lama' => $lama, 'harga_baru' => $d['harga_per_kg'], 'user_id' => $r->user()->id,
        ]);
        if ($kunci) {
            HargaRiwayat::create([
                'tanggal' => $d['tanggal'], 'aksi' => 'kunci', 'harga_baru' => $d['harga_per_kg'], 'user_id' => $r->user()->id,
            ]);
        }

        return back()->with('ok', 'Harga ' . \App\Support\Fmt::tgl($d['tanggal']) . ' disimpan' . ($kunci ? ' dan dikunci.' : ' (belum dikunci, transaksi baru bisa jalan setelah dikunci).'));
    }

    public function buka(Request $r, HargaHarian $harga)
    {
        $d = $r->validate(['alasan' => 'required|string|min:5|max:200']);

        if (Pembayaran::where('tanggal', $harga->tanggal)->where('status', 'sah')->exists()) {
            return back()->withErrors(['alasan' => 'Harga tidak bisa dibuka karena sudah ada nota sah di tanggal itu.']);
        }

        $harga->update(['terkunci' => false, 'dikunci_oleh' => null, 'dikunci_at' => null]);
        HargaRiwayat::create([
            'tanggal' => $harga->tanggal, 'aksi' => 'buka_kunci', 'harga_lama' => $harga->harga_per_kg,
            'user_id' => $r->user()->id, 'alasan' => $d['alasan'],
        ]);

        return back()->with('ok', 'Kunci harga dibuka. Jangan lupa kunci lagi setelah diubah.');
    }
}
