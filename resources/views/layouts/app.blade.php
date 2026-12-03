<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Kasir Ram Sawit</title>
    @include('partials.head')
</head>
<body class="bg-paper font-sans text-slate-800 antialiased">
@php
    $u = auth()->user();
    $semua = ['owner', 'kasir'];
    $ikon = [
        'dashboard'  => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'tiket'      => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'sortasi'    => '<path d="M4 5h16l-6 7v6l-4 2v-8z"/>',
        'kasir'      => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>',
        'nota'       => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'bon'        => '<path d="M7 7h12l-3-3M17 17H5l3 3"/>',
        'tutup'      => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>',
        'petani'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'kendaraan'  => '<path d="M2 6h11v10H2zM13 9h4l4 4v3h-8"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'harga'      => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
        'kategori'   => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'laporan'    => '<path d="M4 20V4M4 20h16M8 16v-5M12 16V7M16 16v-8"/>',
        'kpi'        => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/>',
        'periksa'    => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4M8.5 11l2 2 3.5-4"/>',
        'audit'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users'      => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5M17 5a3.5 3.5 0 010 7M19 15c2 .7 3 2.2 3 4.5"/>',
        'atur'       => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'ram'        => '<path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6M9 11h.01M15 11h.01"/>',
    ];
    // [kelompok, nama, rute, pola, peran, ikon]
    $menu = [
        ['Operasional', 'Dashboard', 'dashboard', 'dashboard', $semua, 'dashboard'],
        ['Operasional', 'Tiket Timbang', 'tiket.index', 'tiket.*', $semua, 'tiket'],
        ['Operasional', 'Sortasi', 'sortasi.index', 'sortasi.*', ['owner', 'kasir'], 'sortasi'],
        ['Operasional', 'Kasir / Bayar', 'kasir.index', 'kasir.*', ['kasir'], 'kasir'],
        ['Operasional', 'Nota', 'nota.index', 'nota.*', ['owner', 'kasir'], 'nota'],
        ['Operasional', 'Bon Petani', 'bon.index', 'bon.*', ['owner', 'kasir'], 'bon'],
        ['Operasional', 'Tutup Kasir', 'tutup.index', 'tutup.*', ['owner', 'kasir'], 'tutup'],
        ['Data master', 'Petani', 'petani.index', 'petani.*', ['owner', 'kasir'], 'petani'],
        ['Data master', 'Kendaraan', 'kendaraan.index', 'kendaraan.*', ['owner', 'kasir'], 'kendaraan'],
        ['Data master', 'Harga Harian', 'harga.index', 'harga.*', ['owner'], 'harga'],
        ['Data master', 'Kategori Sortasi', 'kategori.index', 'kategori.*', ['owner'], 'kategori'],
        ['Pengawasan', 'Laporan', 'laporan.index', 'laporan.*', ['owner'], 'laporan'],
        ['Pengawasan', 'KPI', 'kpi.index', 'kpi.*', ['owner'], 'kpi'],
        ['Pengawasan', 'Pemeriksaan', 'pemeriksaan.index', 'pemeriksaan.*', ['owner'], 'periksa'],
        ['Pengawasan', 'Log Audit', 'auditlog.index', 'auditlog.*', ['owner'], 'audit'],
        ['Sistem', 'Pengguna', 'users.index', 'users.*', ['owner'], 'users'],
        ['Sistem', 'Pengaturan', 'pengaturan.index', 'pengaturan.*', ['owner'], 'atur'],
    ];
    // Admin platform hanya mengelola daftar ram (tidak punya menu operasional)
    if ($u->isSuperadmin()) {
        $menu = [['Platform', 'Daftar Ram', 'admin.ram.index', 'admin.ram.*', ['superadmin'], 'ram']];
    }
    $namaRam = $u->ram?->nama;
    $grup = collect($menu)->filter(fn ($m) => in_array($u->role, $m[4]))->groupBy(0);
    $inisial = mb_strtoupper(mb_substr($u->name, 0, 1));
@endphp
<div class="min-h-screen md:flex" x-data="{ buka: false }">
    <aside class="md:w-64 md:shrink-0 md:sticky md:top-0 md:h-screen bg-emerald-900 text-emerald-50 md:flex md:flex-col">
        <div class="flex items-center justify-between gap-3 px-4 py-3.5 md:px-5 md:py-6">
            <a href="{{ $u->isSuperadmin() ? route('admin.ram.index') : route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                @include('partials.logo', ['class' => 'h-10 w-10 shrink-0'])
                <span>
                    <span class="block font-display text-[19px] font-bold leading-none tracking-tight text-white">Ram Sawit</span>
                    <span class="mt-1 block max-w-[11rem] truncate text-xs text-emerald-300" title="{{ $namaRam }}">{{ $namaRam ?? 'Admin platform' }}</span>
                </span>
            </a>
            <button type="button" class="md:hidden rounded-lg border border-emerald-700 px-3 py-1.5 text-sm font-medium text-emerald-50 hover:bg-emerald-800"
                    @click="buka = !buka" :aria-expanded="buka" aria-label="Buka menu">
                <span x-text="buka ? 'Tutup' : 'Menu'">Menu</span>
            </button>
        </div>

        <div class="md:flex md:min-h-0 md:flex-1 md:flex-col" :class="buka ? '' : 'hidden md:flex'">
            <nav class="px-3 pb-4 md:flex-1 md:overflow-y-auto space-y-4" aria-label="Menu utama">
                @foreach ($grup as $namaGrup => $items)
                    <div>
                        <div class="px-3 pb-1.5 text-xs font-medium text-emerald-400">{{ $namaGrup }}</div>
                        <div class="space-y-0.5">
                            @foreach ($items as [, $nama, $rute, $pola, , $ik])
                                @php $aktif = request()->routeIs($pola); @endphp
                                <a href="{{ route($rute) }}"
                                   class="relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition
                                          {{ $aktif ? 'bg-white/10 font-semibold text-white before:absolute before:left-0 before:top-2 before:bottom-2 before:w-[3px] before:rounded-full before:bg-sawit-500' : 'text-emerald-100/80 hover:bg-white/5 hover:text-white' }}"
                                   @if ($aktif) aria-current="page" @endif>
                                    <svg class="h-[18px] w-[18px] shrink-0 {{ $aktif ? 'text-sawit-400' : 'text-emerald-300' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon[$ik] !!}</svg>
                                    {{ $nama }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-3">
                <div class="flex items-center gap-3 rounded-xl bg-white/5 p-3">
                    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-sawit-500 font-display text-sm font-bold text-emerald-950">{{ $inisial }}</div>
                    <a href="{{ route('akun.edit') }}" class="min-w-0 flex-1" title="Ganti password">
                        <div class="truncate text-sm font-semibold text-white">{{ $u->name }}</div>
                        <div class="truncate text-xs text-emerald-300">{{ $u->role_label }} &middot; ganti password</div>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg p-2 text-emerald-200 hover:bg-white/10 hover:text-white" title="Keluar" aria-label="Keluar">
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H5a1 1 0 00-1 1v14a1 1 0 001 1h4M15 8l4 4-4 4M19 12H9"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <main class="min-w-0 flex-1 p-4 md:px-10 md:py-8">
        <div class="mx-auto max-w-6xl">
            <header class="mb-6">
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">@yield('title')</h1>
                <p class="mt-1 text-sm text-slate-500">@tgl(now(), 'l, d F Y')</p>
            </header>

            @include('partials.flash')

            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
