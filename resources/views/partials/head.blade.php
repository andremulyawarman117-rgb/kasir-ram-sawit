{{-- Ikon & PWA (bisa dipasang ke layar utama di Android dan iPhone/iPad) --}}
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('manifest.json') }}">
<meta name="theme-color" content="#0F2E21">
<meta name="application-name" content="Kasir Ram Sawit">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="Kasir Ram">
<meta name="format-detection" content="telephone=no">

{{-- Tailwind sudah dikompilasi ke file lokal (tidak lagi lewat CDN): cepat di jaringan lemah dan bisa di-cache. --}}
<link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
<script defer src="{{ asset('js/alpine.min.js') }}"></script>
<script defer src="{{ asset('js/pwa.js') }}?v={{ @filemtime(public_path('js/pwa.js')) }}"></script>
