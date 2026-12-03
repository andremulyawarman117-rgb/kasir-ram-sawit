<?php

namespace Database\Seeders;

use App\Models\Kendaraan;
use App\Models\Pengaturan;
use App\Models\Petani;
use App\Models\Ram;
use App\Models\User;
use App\Services\RamBaru;
use App\Support\RamAktif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->adminPlatform();

        // Ram & akun contoh hanya dibuat kalau APP_DEMO=true (lokal). Di server sungguhan: false.
        if (config('app.demo')) {
            $this->demo();
        }
    }

    /** Satu-satunya akun yang membuat ram baru. Email & password diatur di .env (SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD). */
    private function adminPlatform(): void
    {
        $email = config('app.superadmin_email');
        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = config('app.superadmin_password');
        $acak = false;
        if (!$password) {
            // Di produksi jangan pernah memakai password bawaan.
            $password = app()->isProduction() ? Str::password(16, symbols: false) : 'password';
            $acak = app()->isProduction();
        }

        User::create([
            'ram_id' => null, 'name' => 'Admin Platform', 'email' => $email,
            'password' => $password, 'role' => User::SUPERADMIN, 'is_active' => true,
        ]);

        $this->command?->info("Admin platform dibuat: {$email}" . ($acak ? " / password: {$password}  (CATAT SEKARANG, tidak ditampilkan lagi)" : ''));
    }

    /**
     * Dua ram contoh dengan data berbeda, untuk mencoba bahwa data tiap ram terpisah.
     * Semua password: password  (HANYA untuk demo lokal).
     */
    private function demo(): void
    {
        $contoh = [
            [
                'ram' => ['nama' => 'Ram Sawit Makmur', 'alamat' => 'Jl. Lintas Sumatera Km 12, Deli Serdang', 'telepon' => '0812-0000-0001', 'zona_waktu' => 'Asia/Jakarta'],
                'owner' => ['Pemilik Makmur', 'owner@ram.test'],
                'kasir' => ['Kasir Makmur', 'kasir@ram.test'],
                'petani' => [
                    ['Pak Slamet', 'petani', '0812-1111-2222', 'BK 1234 AB'],
                    ['Bu Rina', 'petani', '0813-3333-4444', 'BM 5678 CD'],
                    ['CV Sawit Jaya', 'pengepul', '0852-5555-6666', 'BM 9012 EF'],
                ],
            ],
            [
                'ram' => ['nama' => 'Ram Sawit Sentosa', 'alamat' => 'Jl. Trans Kalimantan Km 30, Kotawaringin', 'telepon' => '0812-0000-0002', 'zona_waktu' => 'Asia/Makassar'],
                'owner' => ['Pemilik Sentosa', 'owner2@ram.test'],
                'kasir' => ['Kasir Sentosa', 'kasir2@ram.test'],
                'petani' => [
                    ['Pak Budi', 'petani', '0821-7777-8888', 'KH 1111 AA'],
                    ['Bu Ani', 'petani', '0822-9999-0000', 'KH 2222 BB'],
                ],
            ],
        ];

        foreach ($contoh as $c) {
            if (Ram::where('nama', $c['ram']['nama'])->exists()) {
                continue;
            }

            $ram = RamBaru::buat($c['ram'], ['name' => $c['owner'][0], 'email' => $c['owner'][1], 'password' => 'password']);

            RamAktif::sebagai($ram->id, function () use ($ram, $c) {
                User::create(['ram_id' => $ram->id, 'name' => $c['kasir'][0], 'email' => $c['kasir'][1], 'password' => 'password', 'role' => 'kasir', 'is_active' => true]);

                foreach ($c['petani'] as [$nama, $tipe, $hp, $plat]) {
                    $p = Petani::create([
                        'kode' => Petani::buatKode(), 'nama' => $nama, 'tipe' => $tipe,
                        'telepon' => $hp, 'batas_bon' => Pengaturan::ambil('batas_bon_default'), 'aktif' => true,
                    ]);
                    Kendaraan::create(['petani_id' => $p->id, 'plat' => $plat, 'jenis' => 'Pick up']);
                }
            });
        }
    }
}
