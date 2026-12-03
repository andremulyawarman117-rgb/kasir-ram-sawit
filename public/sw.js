/*
 * Service worker Kasir Ram Sawit.
 *
 * Yang dilakukan:
 *  - menyimpan file statis (CSS, JS, font, ikon) supaya aplikasi terbuka cepat di sinyal lemah,
 *  - kalau internet putus saat membuka halaman, tampil halaman "Tidak ada koneksi" (offline.html).
 *
 * Yang SENGAJA tidak dilakukan:
 *  - tidak menyimpan halaman aplikasi (tiket, nota, kas, laporan) dan tidak menyimpan request POST.
 *    Itu data keuangan dan data tiap ram: jangan sampai tersisa di cache HP yang dipakai bergantian,
 *    dan jangan sampai tampil data basi. Transaksi selalu butuh koneksi ke server.
 *
 * Naikkan VERSI kalau mengubah daftar PRECACHE atau logika di sini.
 */
const VERSI = 'v1';
const CACHE = 'kasir-statis-' + VERSI;
const PRECACHE = ['/offline.html', '/logo-192.png', '/favicon.svg'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((nama) => Promise.all(nama.filter((n) => n.startsWith('kasir-statis-') && n !== CACHE).map((n) => caches.delete(n))))
      .then(() => self.clients.claim())
  );
});

const STATIS = /\.(?:css|js|woff2?|png|jpe?g|svg|ico|webp)$/i;

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname === '/sw.js') return;

  // Buka halaman: selalu dari server. Kalau offline, tampilkan halaman offline.
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
    return;
  }

  // File statis: tampilkan dari cache dulu, perbarui di belakang layar.
  if (STATIS.test(url.pathname)) {
    e.respondWith(
      caches.open(CACHE).then((cache) =>
        cache.match(req).then((cached) => {
          const dariServer = fetch(req)
            .then((res) => {
              if (res && res.ok) cache.put(req, res.clone());
              return res;
            })
            .catch(() => cached);
          return cached || dariServer;
        })
      )
    );
  }
});
