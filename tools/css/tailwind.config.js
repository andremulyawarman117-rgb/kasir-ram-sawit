/** Tema sama dengan yang dulu dipasang lewat CDN di head.blade.php. */
module.exports = {
  content: [
    '../../resources/views/**/*.blade.php',
    '../../public/js/pwa.js',
    '../../app/**/*.php',   // kelas warna di konstanta model (mis. TiketTimbang::WARNA)
    '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        display: ['"Bricolage Grotesque"', '"Plus Jakarta Sans"', 'ui-sans-serif', 'sans-serif'],
      },
      colors: {
        // hijau daun sawit: menggantikan emerald bawaan di semua halaman
        emerald: {
          50: '#EDF6F0', 100: '#D5EBDC', 200: '#A9D5B8', 300: '#78BA92', 400: '#46996D',
          500: '#2B7D54', 600: '#1F6643', 700: '#1A5238', 800: '#153F2C', 900: '#0F2E21', 950: '#0A2018',
        },
        // oranye buah sawit matang
        sawit: { 50: '#FFF4E8', 100: '#FFE3C4', 300: '#FFB96E', 400: '#FFA24A', 500: '#EE7B1E', 600: '#D4620F', 700: '#A84A0C' },
        paper: '#F2F5F1',
      },
    },
  },
  plugins: [],
};
