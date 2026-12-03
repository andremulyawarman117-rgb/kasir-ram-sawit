# Pasang di server supaya bisa dipakai banyak ram dari Android & iPhone

Agar kasir tiap ram bisa membuka aplikasi dari HP masing-masing, aplikasi harus berjalan di **server yang
terhubung internet dengan HTTPS**. HTTPS wajib: tanpa itu HP tidak mau memasang aplikasi ke layar utama (PWA).
Laptop + `php artisan serve` hanya untuk uji coba satu jaringan Wi-Fi.

Satu server dan satu database melayani semua ram. Data tiap ram dipisah oleh aplikasi (kolom `ram_id`).

## Kebutuhan server

- PHP 8.2+ (disarankan 8.3) dengan ekstensi `mbstring`, `openssl`, `pdo_mysql`, `xml`, `ctype`, `tokenizer`, `fileinfo`
- MySQL 8 / MariaDB 10.6+ (SQLite hanya untuk uji coba)
- Composer, Nginx atau Apache, domain, sertifikat HTTPS (Let's Encrypt gratis)
- Spek awal cukup: VPS 1 vCPU / 1-2 GB RAM

## Langkah (VPS Ubuntu 24.04 + Nginx)

```bash
# 1. paket
sudo apt update
sudo apt install -y nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip composer unzip certbot python3-certbot-nginx

# 2. database
sudo mysql -e "CREATE DATABASE kasir_ram CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kasir'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
GRANT ALL ON kasir_ram.* TO 'kasir'@'localhost';"

# 3. unggah zip aplikasi ke /var/www/kasir lalu
cd /var/www/kasir
composer install --no-dev --optimize-autoloader
cp .env.production.example .env      # edit: APP_URL, DB_PASSWORD, SUPERADMIN_EMAIL/PASSWORD
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force          # membuat akun admin platform (APP_DEMO harus false)
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

Nginx (`/etc/nginx/sites-available/kasir`, lalu `ln -s` ke `sites-enabled`):

```nginx
server {
    server_name kasir.contoh-domain.com;
    root /var/www/kasir/public;
    index index.php;
    client_max_body_size 5M;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
    # service worker harus selalu segar
    location = /sw.js { add_header Cache-Control "no-cache"; try_files $uri =404; }
}
```

```bash
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d kasir.contoh-domain.com     # HTTPS otomatis
```

Hosting cPanel: unggah zip, arahkan *document root* domain ke folder `public`, buat database MySQL lewat cPanel,
isi `.env`, jalankan `composer install` dan `php artisan migrate --force` lewat Terminal cPanel atau SSH.

Uji coba cepat tanpa server: jalankan di laptop (`php artisan serve --host=0.0.0.0`) lalu buat tunnel HTTPS
gratis dengan Cloudflare Tunnel (`cloudflared tunnel --url http://localhost:8000`) dan isi `TRUSTED_PROXIES=*`.

## Setelah terpasang

1. Buka `https://domain-kamu`, masuk dengan `SUPERADMIN_EMAIL` dan passwordnya. **Ganti password** (klik nama di kiri bawah).
2. Menu **Daftar Ram** → **+ Ram baru**: isi data ram dan akun pemilik. Ulangi untuk setiap ram.
3. Berikan email + password awal ke pemilik tiap ram. Pemilik membuat akun kasirnya sendiri (menu Pengguna),
   menetapkan harga harian, dan mengatur kategori sortasi.
4. Ram yang berhenti langganan: **Ubah / nonaktifkan** di halaman ram. Pengguna ram itu langsung tidak bisa masuk,
   datanya tetap aman.

## Memasang ke layar utama HP

- **Android (Chrome)**: buka alamat aplikasi, ketuk **Pasang** pada ajakan yang muncul (atau menu ⋮ → *Pasang aplikasi*).
- **iPhone/iPad (Safari)**: buka alamat aplikasi, ketuk **Bagikan** → **Tambahkan ke Layar Utama**.
  Harus Safari; di iOS tidak ada tombol pasang otomatis.

Aplikasi butuh internet untuk mencatat transaksi. Saat sinyal putus tampil halaman "Tidak ada koneksi";
transaksi yang belum tersimpan belum tercatat.

## Cadangan data (wajib)

```bash
# /etc/cron.d/kasir-backup : tiap jam 01:30
30 1 * * * root mysqldump --single-transaction -u kasir -p'GANTI_PASSWORD_KUAT' kasir_ram | gzip > /var/backups/kasir_ram_$(date +\%F).sql.gz
```

Salin berkas cadangan ke tempat lain (Google Drive, server lain) secara berkala. Uji pemulihan sesekali.

## Memperbarui aplikasi

```bash
cd /var/www/kasir && composer install --no-dev --optimize-autoloader
php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Kalau mengubah tampilan (`.blade.php`): `cd tools/css && npm install && npm run build`, lalu unggah `public/css/app.css`.

## Catatan keamanan

- `APP_DEBUG=false` dan `APP_DEMO=false` di server. Jangan pernah mengunggah `.env` ke tempat publik.
- Password admin platform harus kuat; akun ini bisa menonaktifkan ram dan mereset password pemilik
  (setiap reset tercatat di log audit ram yang bersangkutan).
- Jalankan tes isolasi sebelum rilis: `php artisan test --filter=IsolasiRamTest`.
