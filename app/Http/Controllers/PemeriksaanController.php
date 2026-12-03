<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\TiketTimbang;
use App\Services\Kalkulator;
use Carbon\Carbon;
use App\Support\RamAktif;
use Illuminate\Http\Request;

/**
 * Halaman pemeriksa: rekonsiliasi tiket timbang vs nota + audit sampel mingguan.
 */
class PemeriksaanController extends Controller
{
    public function index(Request $r)
    {
        $acuan = Carbon::parse($r->query('tanggal', now()->toDateString()));
        $d1 = $acuan->copy()->startOfWeek()->toDateString();
        $d2 = $acuan->copy()->endOfWeek()->toDateString();
        $seed = (int) $r->query('seed', 0);

        // --- Rekonsiliasi (seluruh data) ---
        $lunasTanpaNota = TiketTimbang::with('petani')->where('status', 'lunas')
            ->whereDoesntHave('notaSah')->get();

        $urut = Pembayaran::orderBy('urut')->pluck('urut')->all();
        $loncat = [];
        for ($i = 1, $n = count($urut); $i < $n; $i++) {
            if ($urut[$i] - $urut[$i - 1] > 1) {
                $loncat[] = Pembayaran::formatNomor($urut[$i - 1] + 1) . ' s/d ' . Pembayaran::formatNomor($urut[$i] - 1);
            }
        }

        $tidakCocok = Pembayaran::with('tiket')->where('status', 'sah')->get()->filter(function ($n) {
            $hit = Kalkulator::hitung($n->netto, $n->persen_sortasi, $n->harga_per_kg, $n->potongan_bon, $n->potongan_lain);
            return $hit['total_dibayar'] !== (int) $n->total_dibayar
                || $hit['netto_bayar'] !== (int) $n->netto_bayar
                || (int) $n->netto !== (int) $n->tiket->netto;
        });

        // --- Sampel acak mingguan (stabil per minggu + seed, klik "acak ulang" untuk ganti) ---
        $nota = Pembayaran::with(['tiket.petani', 'pemeriksaans.pemeriksa'])
            ->where('status', 'sah')->whereBetween('tanggal', [$d1, $d2])->get();
        $sampel = $nota->sortBy(fn ($n) => md5($n->id . '|' . $d1 . '|' . $seed))->take(10)->values();

        $riwayat = Pemeriksaan::with(['pembayaran', 'pemeriksa'])->latest('id')->limit(15)->get();

        return view('pemeriksaan.index', compact('d1', 'd2', 'seed', 'acuan', 'lunasTanpaNota', 'loncat', 'tidakCocok', 'sampel', 'riwayat', 'nota'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'pembayaran_id' => ['required', RamAktif::exists('pembayaran')],
            'hasil' => 'required|in:sesuai,tidak_sesuai',
            'catatan' => 'nullable|string|max:200|required_if:hasil,tidak_sesuai',
        ], ['catatan.required_if' => 'Isi catatan temuan kalau hasilnya tidak sesuai.']);

        Pemeriksaan::create($d + ['pemeriksa_id' => $r->user()->id]);
        return back()->with('ok', 'Hasil pemeriksaan tersimpan.');
    }
}
