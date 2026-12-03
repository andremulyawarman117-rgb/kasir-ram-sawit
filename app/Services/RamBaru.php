<?php

namespace App\Services;

use App\Models\KategoriSortasi;
use App\Models\Pengaturan;
use App\Models\Ram;
use App\Models\User;
use App\Support\RamAktif;
use Illuminate\Support\Facades\DB;

/**
 * Membuat ram baru lengkap dengan akun pemilik, pengaturan awal, dan kategori sortasi contoh,
 * dalam satu transaksi (gagal di tengah = tidak ada yang tersimpan).
 */
class RamBaru
{
    /**
     * @param array{nama:string, alamat?:?string, telepon?:?string, zona_waktu?:string} $ram
     * @param array{name:string, email:string, password:string} $owner
     */
    public static function buat(array $ram, array $owner): Ram
    {
        return DB::transaction(function () use ($ram, $owner) {
            $r = Ram::create([
                'kode' => Ram::buatKode(),
                'nama' => $ram['nama'],
                'alamat' => $ram['alamat'] ?? null,
                'telepon' => $ram['telepon'] ?? null,
                'zona_waktu' => $ram['zona_waktu'] ?? 'Asia/Jakarta',
                'aktif' => true,
            ]);

            // Semua data di bawah ini otomatis ber-ram_id = $r->id
            RamAktif::sebagai($r->id, function () use ($r, $owner) {
                User::create([
                    'ram_id' => $r->id,
                    'name' => $owner['name'],
                    'email' => $owner['email'],
                    'password' => $owner['password'],
                    'role' => 'owner',
                    'is_active' => true,
                ]);

                foreach (Pengaturan::DEFAULT as $kunci => $nilai) {
                    Pengaturan::simpan($kunci, (int) $nilai);
                }

                foreach (KategoriSortasi::CONTOH as [$nama, $persen, $ket]) {
                    KategoriSortasi::create(['nama' => $nama, 'persen' => $persen, 'keterangan' => $ket, 'aktif' => true]);
                }
            });

            return $r;
        });
    }
}
