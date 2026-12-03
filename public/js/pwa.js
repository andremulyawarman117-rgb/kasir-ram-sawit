/*
 * PWA: daftarkan service worker + ajakan "pasang ke layar utama".
 *  - Android (Chrome/Edge): tombol "Pasang" memakai prompt bawaan browser.
 *  - iPhone/iPad (Safari): iOS tidak punya prompt, jadi ditampilkan petunjuk manual.
 * Ajakan tidak muncul kalau aplikasi sudah dibuka dari layar utama, dan bisa ditutup (muncul lagi 14 hari kemudian).
 */
(function () {
  'use strict';

  // --- Service worker (hanya jalan di HTTPS atau localhost, aturan browser) ---
  var aman = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
  if ('serviceWorker' in navigator && aman) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js').catch(function () {});
    });
  }

  // --- Ajakan pasang ---
  var KUNCI = 'kasir-pasang-ditutup';
  var TEMPO = 14 * 24 * 3600 * 1000;

  function sudahTerpasang() {
    return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  }
  function baruSajaDitutup() {
    try {
      var t = parseInt(localStorage.getItem(KUNCI) || '0', 10);
      return t && Date.now() - t < TEMPO;
    } catch (e) { return false; }
  }
  function catatDitutup() {
    try { localStorage.setItem(KUNCI, String(Date.now())); } catch (e) {}
  }
  var ua = navigator.userAgent || '';
  var iOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

  if (sudahTerpasang() || baruSajaDitutup()) return;

  var event = null;

  function tampil(isi, tombolPasang) {
    if (document.getElementById('pasang-ajakan')) return;
    var el = document.createElement('div');
    el.id = 'pasang-ajakan';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-label', 'Pasang aplikasi');
    el.className = 'print:hidden fixed inset-x-3 bottom-3 z-50 mx-auto flex max-w-md items-start gap-3 rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-2xl';
    el.innerHTML =
      '<img src="/logo-192.png" alt="" class="h-11 w-11 shrink-0 rounded-xl">' +
      '<div class="min-w-0 flex-1 text-sm">' +
        '<div class="font-semibold text-slate-900">Pasang Kasir Ram di HP</div>' +
        '<div class="mt-0.5 text-slate-600">' + isi + '</div>' +
        '<div class="mt-3 flex gap-2">' +
          (tombolPasang ? '<button type="button" data-aksi="pasang" class="btn-primary !py-2">Pasang</button>' : '') +
          '<button type="button" data-aksi="tutup" class="btn-ghost !py-2">Nanti saja</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(el);
    el.addEventListener('click', function (e) {
      var aksi = e.target && e.target.getAttribute('data-aksi');
      if (aksi === 'tutup') { catatDitutup(); el.remove(); }
      if (aksi === 'pasang' && event) {
        event.prompt();
        event.userChoice.finally(function () { event = null; el.remove(); });
      }
    });
  }

  if (iOS) {
    window.addEventListener('load', function () {
      setTimeout(function () {
        tampil('Ketuk tombol <b>Bagikan</b> (kotak dengan panah ke atas) di Safari, lalu pilih <b>Tambahkan ke Layar Utama</b>.', false);
      }, 2500);
    });
  } else {
    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault();
      event = e;
      tampil('Buka lebih cepat dari layar utama, tampil layar penuh seperti aplikasi biasa.', true);
    });
    window.addEventListener('appinstalled', function () {
      var el = document.getElementById('pasang-ajakan');
      if (el) el.remove();
    });
  }
})();
