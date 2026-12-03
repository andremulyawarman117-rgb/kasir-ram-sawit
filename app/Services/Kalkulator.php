<?php

namespace App\Services;

/**
 * Semua hitungan uang & berat ada di sini (satu aturan pembulatan untuk semua transaksi).
 * Sesuai laporan bagian 6:
 *   Netto          = Bruto - Tara
 *   Netto Bayar    = Netto - (Netto x % Potongan Sortasi)
 *   Nilai Pembelian= Netto Bayar x Harga per kg
 *   Total Dibayar  = Nilai Pembelian - Potongan Lain (bon, ongkos, dll.)
 *
 * Aturan pembulatan: potongan sortasi dibulatkan ke kg terdekat (0,5 ke atas naik).
 * Semua perhitungan pakai bilangan bulat (integer) supaya tidak ada selisih desimal.
 */
class Kalkulator
{
    public static function netto(int $bruto, int $tara): int
    {
        return $bruto - $tara;
    }

    public static function hitung(int $netto, $persenSortasi, int $hargaPerKg, int $potonganBon = 0, int $potonganLain = 0): array
    {
        $bp = (int) round(((float) $persenSortasi) * 100);      // persen dalam basis point (3,00% = 300)
        $potonganKg = intdiv($netto * $bp + 5000, 10000);       // bulatkan ke kg terdekat
        $nettoBayar = $netto - $potonganKg;
        $nilai = $nettoBayar * $hargaPerKg;
        $total = $nilai - $potonganBon - $potonganLain;

        return [
            'netto' => $netto,
            'persen_sortasi' => $bp / 100,
            'potongan_sortasi_kg' => $potonganKg,
            'netto_bayar' => $nettoBayar,
            'harga_per_kg' => $hargaPerKg,
            'nilai_pembelian' => $nilai,
            'potongan_bon' => $potonganBon,
            'potongan_lain' => $potonganLain,
            'total_dibayar' => $total,
        ];
    }
}
