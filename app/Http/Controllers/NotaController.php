<?php

namespace App\Http\Controllers;

use App\Models\Bon;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotaController extends Controller
{
    public function index(Request $r)
    {
        $dari = $r->query('dari', now()->toDateString());
        $sampai = $r->query('sampai', now()->toDateString());
        $status = $r->query('status');
        $q = trim((string) $r->query('q'));

        $data = Pembayaran::with(['tiket.petani', 'kasir'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($q, fn ($x) => $x->where('nomor_nota', 'like', "%$q%"))
            ->orderByDesc('urut')->paginate(30)->withQueryString();

        return view('nota.index', compact('data', 'dari', 'sampai', 'status', 'q'));
    }

    public function show(Pembayaran $pembayaran)
    {
        $pembayaran->load(['tiket.petani', 'tiket.kendaraan', 'tiket.sortasi.items', 'kasir', 'tutupKasir']);
        return view('nota.show', ['nota' => $pembayaran]);
    }

    public function cetak(Pembayaran $pembayaran)
    {
        $pembayaran->load(['tiket.petani', 'tiket.kendaraan', 'tiket.sortasi.items', 'kasir']);
        return view('nota.cetak', ['nota' => $pembayaran]);
    }

    /** Pembatalan nota hanya oleh pemilik, dengan alasan, dan hanya sebelum masuk tutup kasir. */
    public function batal(Request $r, Pembayaran $pembayaran)
    {
        $d = $r->validate(['alasan' => 'required|string|min:5|max:200']);

        if ($pembayaran->status !== 'sah') {
            return back()->withErrors(['alasan' => 'Nota ini sudah dibatalkan.']);
        }
        if ($pembayaran->tutup_kasir_id) {
            return back()->withErrors(['alasan' => 'Nota sudah masuk tutup kasir, tidak bisa dibatalkan.']);
        }

        DB::transaction(function () use ($pembayaran, $d, $r) {
            $pembayaran->update([
                'status' => 'batal', 'alasan_batal' => $d['alasan'], 'dibatalkan_oleh' => $r->user()->id,
            ]);

            if ($pembayaran->potongan_bon > 0) {
                Bon::create([
                    'petani_id' => $pembayaran->tiket->petani_id, 'jenis' => 'koreksi', 'jumlah' => $pembayaran->potongan_bon,
                    'status' => 'disetujui', 'pembayaran_id' => $pembayaran->id,
                    'keterangan' => "Koreksi pembatalan nota {$pembayaran->nomor_nota}",
                    'diajukan_oleh' => $r->user()->id, 'diproses_oleh' => $r->user()->id, 'diproses_at' => now(),
                ]);
            }

            // Tiket kembali ke antrean bayar supaya bisa dibuatkan nota baru yang benar
            $pembayaran->tiket->update(['status' => 'menunggu_bayar']);
        });

        return redirect()->route('nota.show', $pembayaran)->with('ok', 'Nota dibatalkan. Tiket kembali ke antrean kasir.');
    }
}
