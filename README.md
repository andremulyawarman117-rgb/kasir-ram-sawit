# Aplikasi Kasir Ram Sawit (Laravel) , multi-ram

**Versi ini dipakai banyak ram sekaligus.** Tiap ram punya data sendiri (petani, harga, tiket, nota, kas, bon,
pengguna, log audit, pengaturan) dan tidak bisa melihat atau mengubah data ram lain. Admin platform membuat ram
baru di menu **Daftar Ram**. Bisa dipasang ke layar utama Android dan iPhone/iPad (PWA).
Cara pasang di server: lihat **DEPLOY.md**. Daftar perubahan: **CHANGELOG.md**.

Aplikasi ini dibuat berdasarkan **Laporan Analisis Kasir Ram Sawit** (bagian 4–9): alur
tiket timbang → sortasi → kasir → nota → tutup kasir, dengan pemisahan peran dan log audit.

Isi folder ini adalah **overlay**: cuma file yang kita tulis sendiri (app, database, resources, routes).
Kamu tempel ke project Laravel baru, jadi tidak ada file framework yang ikut.

## Kebutuhan

- PHP 8.2+ (ekstensi `pdo_sqlite`, `mbstring`, `openssl` aktif — bawaan XAMPP/Laragon biasanya sudah)
- Composer
- VS Code
- Internet saat dipakai (Tailwind & Alpine.js dimuat dari CDN, jadi tidak perlu `npm`)

## Cara pasang

1. Buka terminal VS Code, buat project Laravel baru:

   ```bash
   composer create-project laravel/laravel kasir-ram-sawit
   ```

2. **Salin isi folder ini ke dalam project itu** (gabungkan folder `app`, `database`, `resources`, `routes`;
   kalau ditanya timpa file, pilih timpa. File yang ditimpa: `app/Models/User.php`,
   `app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php`, `routes/web.php`).

3. Buka `.env`, ubah/tambah baris ini (tambah juga `APP_DEMO=true` untuk 2 ram contoh):

   ```env
   APP_NAME="Kasir Ram Sawit"
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   DB_CONNECTION=sqlite
   ```

   (Laravel 11/12 sudah memakai SQLite secara bawaan. Kalau mau MySQL, isi `DB_*` seperti biasa.)

4. Jalankan:

   ```bash
   cd kasir-ram-sawit
   php artisan migrate --seed
   php artisan serve
   ```

   Kalau ditanya "database.sqlite belum ada, buat?" jawab **yes**.

5. Buka http://127.0.0.1:8000

## Akun demo (password semuanya `password`, hanya kalau `APP_DEMO=true`)

| Peran | Email | Ram |
|---|---|---|
| Admin platform | admin@platform.test | (kelola daftar ram) |
| Pemilik | owner@ram.test | Ram Sawit Makmur |
| Kasir | kasir@ram.test | Ram Sawit Makmur |
| Pemilik | owner2@ram.test | Ram Sawit Sentosa |
| Kasir | kasir2@ram.test | Ram Sawit Sentosa |

Coba login sebagai `owner@ram.test`, buat tiket, lalu login sebagai `owner2@ram.test`: datanya tidak tampak.

**Ganti password-nya (menu Pengguna) kalau dipakai sungguhan.**

## Urutan coba dari awal

1. Login **Pemilik** → *Harga Harian* → isi harga hari ini (contoh 2500) → centang kunci → simpan.
   (Tanpa harga terkunci, tiket timbang tidak bisa dibuat.)
2. Login **Kasir** → *Tiket Timbang* → tiket baru (pilih petani, isi bruto 5200) → isi tara 1400. Netto = 3.800 kg.
3. Masih sebagai Kasir → *Sortasi* → centang kategori (mis. buah mentah 3%).
4. *Kasir / Bayar* → Bayar. Dengan contoh laporan (3.800 kg, sortasi 3%, Rp 2.500/kg, bon Rp 500.000)
   hasilnya **Rp 8.715.000**, sama dengan Tabel 5 laporan. Nota bisa dicetak (format struk 80 mm).
5. Akhir hari, **Kasir** → *Tutup Kasir* → isi uang fisik. **Pemilik** → review.
6. **Pemilik** → *Laporan*, *KPI*, *Pemeriksaan*, *Log Audit*, *Pengguna*, *Pengaturan*.

## Pembagian peran (2 akun)

| | Pemilik | Kasir |
|---|:-:|:-:|
| Harga harian, kategori sortasi, pengguna, pengaturan | ✔ | |
| Laporan, KPI, pemeriksaan, log audit | ✔ | |
| Setujui bon, review tutup kasir, batalkan nota | ✔ | |
| Tiket timbang, sortasi, petani, kendaraan | ✔ | ✔ |
| Nota, bon (lihat), tutup kasir (lihat) | ✔ | ✔ |
| Bayar petani, ajukan bon, tutup kasir | | ✔ |

Hanya kasir yang memegang uang. Pemilik tidak bisa membayar, kasir tidak bisa mengubah harga.

## Kebutuhan laporan → fitur

| Laporan | Di aplikasi |
|---|---|
| Bag. 7 no. 1 tiket timbang unik | Menu Tiket Timbang, nomor `TKT-YYYYMMDD-0001`, netto = bruto − tara |
| 7 no. 2 master petani, kendaraan, saldo bon | Menu Petani, Kendaraan, Bon Petani |
| 7 no. 3 harga harian + riwayat + hak akses | Menu Harga Harian (hanya pemilik), riwayat tiap ubah/kunci/buka kunci |
| 7 no. 4 kategori sortasi baku | Menu Kategori Sortasi; besaran disimpan per transaksi |
| 7 no. 5 hitung otomatis | `app/Services/Kalkulator.php`, dihitung ulang di server saat bayar |
| 7 no. 6 tunai / transfer + bukti | Form bayar (transfer wajib no. referensi) |
| 7 no. 7 nota / struk | Nota bernomor urut `NT-000001`, halaman cetak 80 mm |
| 7 no. 8 tutup kasir & rekonsiliasi | Menu Tutup Kasir (+ halaman Pemeriksaan untuk rekonsiliasi) |
| 7 no. 9 laporan harian/mingguan/bulanan | Menu Laporan (+ unduh CSV) |
| 7 no. 10 log audit | Menu Log Audit (semua tambah/ubah/hapus tercatat) |
| Bag. 8 pemisahan tugas (Tabel 6) | 2 peran (pemilik & kasir); kasir tidak bisa ubah harga/kategori/pengguna, pemilik tidak bisa pegang kas |
| Bag. 8 bon butuh persetujuan + batas | Kasir mengajukan, pemilik menyetujui, ada batas bon per petani |
| Bag. 8 batasi kas di laci | Pengaturan "batas uang tunai di laci" + saran setor saat tutup kasir |
| Bag. 8 audit sampel mingguan | Menu Pemeriksaan, dipakai pemilik (10 nota acak per minggu, hitung ulang otomatis) |
| Bag. 9 KPI (Tabel 7) | Menu KPI |

## Aturan hitung (bagian 6)

```
Netto           = Bruto − Tara
Potongan sortasi= Netto × % sortasi   (dibulatkan ke kg terdekat, 0,5 naik)
Netto bayar     = Netto − potongan sortasi
Nilai pembelian = Netto bayar × harga per kg
Total dibayar   = Nilai pembelian − potongan bon − potongan lain
```

Semua pakai bilangan bulat (kg dan rupiah), jadi satu aturan pembulatan yang sama untuk semua transaksi.

## Yang belum ada (jujur)

- **Mode offline penuh.** Transaksi selalu butuh koneksi ke server. Saat internet putus hanya tampil halaman
  pemberitahuan. Tailwind, Alpine, dan font sudah lokal (tidak butuh CDN), jadi aplikasi cepat terbuka.
- **Cetak ke printer thermal Bluetooth dari HP** belum terhubung langsung; nota dicetak lewat dialog cetak
  browser (AirPrint di iOS, dialog cetak/PDF di Android).
- **Integrasi jembatan timbang otomatis**: berat diinput manual dulu (sesuai catatan laporan Tabel 8).
- **Cadangan data**: untuk SQLite cukup salin `database/database.sqlite` secara berkala.
- Angka kategori sortasi dan batas bon di seeder cuma **contoh**. Sesuaikan dengan kebijakan ram / Pergub.
- Aplikasi ini belum diuji dengan data lapangan, sama seperti catatan di laporan.
