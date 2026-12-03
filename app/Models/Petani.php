<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Petani extends Model
{
    use Auditable, PerRam;

    protected $table = 'petani';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean'];

    public function kendaraan()
    {
        return $this->hasMany(Kendaraan::class);
    }

    public function tikets()
    {
        return $this->hasMany(TiketTimbang::class);
    }

    public function bons()
    {
        return $this->hasMany(Bon::class);
    }

    public static function buatKode(): string
    {
        // Urutan per ram (query sudah ter-scope): ram baru mulai lagi dari PTN-0001.
        $maks = static::pluck('kode')->map(fn ($k) => (int) substr($k, 4))->max() ?? 0;

        return 'PTN-' . str_pad((string) ($maks + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Saldo bon = pinjaman disetujui - potongan + koreksi (pembatalan nota). */
    public function saldoBon(): int
    {
        $q = fn ($jenis, $status = null) => (int) $this->bons()->where('jenis', $jenis)
            ->when($status, fn ($x) => $x->where('status', $status))->sum('jumlah');

        return $q('pinjam', 'disetujui') - $q('potong') + $q('koreksi');
    }

    /** Pengajuan bon yang masih menunggu persetujuan. */
    public function bonMenunggu(): int
    {
        return (int) $this->bons()->where('jenis', 'pinjam')->where('status', 'menunggu')->sum('jumlah');
    }

    /**
     * Bon macet = sisa pinjaman yang sudah lewat jatuh tempo.
     * Pembayaran dialokasikan ke pinjaman paling lama dulu (FIFO).
     */
    public function bonMacet(): int
    {
        $terbayar = (int) $this->bons()->where('jenis', 'potong')->sum('jumlah')
            - (int) $this->bons()->where('jenis', 'koreksi')->sum('jumlah');

        $macet = 0;
        $pinjaman = $this->bons()->where('jenis', 'pinjam')->where('status', 'disetujui')
            ->orderBy('diproses_at')->orderBy('id')->get();

        foreach ($pinjaman as $p) {
            $sisa = $p->jumlah;
            if ($terbayar > 0) {
                $pakai = min($terbayar, $sisa);
                $sisa -= $pakai;
                $terbayar -= $pakai;
            }
            if ($sisa > 0 && $p->jatuh_tempo && $p->jatuh_tempo < now()->toDateString()) {
                $macet += $sisa;
            }
        }
        return $macet;
    }
}
