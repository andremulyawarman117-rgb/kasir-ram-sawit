@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $u = auth()->user();
    $baris = [1, 2, 3, 4, 3, 2, 1];
    $tahap = [
        'menunggu_tara'    => ['Menunggu tara', 'border-amber-400'],
        'menunggu_sortasi' => ['Menunggu sortasi', 'border-sky-400'],
        'menunggu_bayar'   => ['Menunggu bayar', 'border-violet-400'],
        'lunas'            => ['Lunas', 'border-emerald-500'],
    ];
@endphp

{{-- Papan harga hari ini --}}
<section class="relative mb-5 overflow-hidden rounded-3xl bg-emerald-900 p-6 text-white md:p-8">
    <svg class="pointer-events-none absolute -bottom-16 -right-12 h-80 w-80 text-sawit-500 opacity-[.14]" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
        @foreach ($baris as $i => $n)
            @for ($j = 0; $j < $n; $j++)
                <circle cx="{{ 100 + ($j - ($n - 1) / 2) * 34 }}" cy="{{ 20 + $i * 30 }}" r="15"/>
            @endfor
        @endforeach
    </svg>

    <div class="relative flex flex-wrap items-end justify-between gap-5">
        <div>
            <div class="text-sm text-emerald-200">Harga TBS hari ini, @tgl($hari)</div>
            @if ($harga)
                <div class="mt-2 flex flex-wrap items-baseline gap-x-3 gap-y-2">
                    <span class="font-display text-5xl font-bold tracking-tight text-sawit-400 tabular-nums md:text-6xl">@rp($harga->harga_per_kg)</span>
                    <span class="text-lg text-emerald-200">per kg</span>
                </div>
                @if ($harga->terkunci)
                    <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-xs font-semibold text-emerald-200">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                        Terkunci
                    </span>
                @else
                    <span class="mt-3 inline-flex items-center rounded-full bg-amber-300/20 px-3 py-1 text-xs font-semibold text-amber-200">Belum dikunci</span>
                @endif
            @else
                <div class="mt-2 font-display text-3xl font-bold text-rose-300">Belum ditetapkan</div>
            @endif
        </div>

        @if ($u->role === 'owner')
            <a href="{{ route('harga.index') }}" class="btn-accent">Atur harga</a>
        @elseif (!($harga && $harga->terkunci))
            <p class="max-w-xs text-sm text-rose-200">Transaksi belum bisa dimulai sampai pemilik mengunci harga.</p>
        @endif
    </div>
</section>

{{-- Peringatan --}}
@if ($belumTutup > 0 && in_array($u->role, ['kasir', 'owner']))
    <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Ada {{ $belumTutup }} nota hari sebelumnya yang belum masuk tutup kasir. Nanti ikut terhitung saat tutup kasir hari ini.
    </div>
@endif
@if ($u->role === 'owner' && ($bonMenunggu || $reviewMenunggu))
    <div class="mb-4 space-x-4 rounded-xl border border-sky-300 bg-sky-50 px-4 py-3 text-sm text-sky-900">
        @if ($bonMenunggu) <a class="font-medium underline" href="{{ route('bon.index') }}">{{ $bonMenunggu }} pengajuan bon menunggu persetujuan</a> @endif
        @if ($reviewMenunggu) <a class="font-medium underline" href="{{ route('tutup.index') }}">{{ $reviewMenunggu }} tutup kasir menunggu review</a> @endif
    </div>
@endif

{{-- Ringkasan hari ini --}}
<div class="card mb-6 overflow-hidden">
    <div class="grid grid-cols-2 gap-px bg-slate-100 lg:grid-cols-4">
        <div class="bg-white p-5"><div class="text-sm text-slate-500">Transaksi lunas</div><div class="mt-1 font-display text-3xl font-bold text-slate-900 tabular-nums">{{ $ringkas['transaksi'] }}</div></div>
        <div class="bg-white p-5"><div class="text-sm text-slate-500">Tonase dibayar</div><div class="mt-1 font-display text-3xl font-bold text-slate-900 tabular-nums">@kg($ringkas['tonase'])</div></div>
        <div class="bg-white p-5"><div class="text-sm text-slate-500">Nilai pembelian</div><div class="mt-1 font-display text-2xl font-bold text-slate-900 tabular-nums">@rp($ringkas['nilai'])</div></div>
        <div class="bg-white p-5"><div class="text-sm text-slate-500">Total dibayar</div><div class="mt-1 font-display text-2xl font-bold text-emerald-700 tabular-nums">@rp($ringkas['dibayar'])</div></div>
    </div>
</div>

{{-- Antrean per tahap (urut sesuai alur) --}}
<h2 class="mb-3">Antrean hari ini</h2>
<div class="mb-7 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    @foreach ($tahap as $k => [$label, $garis])
        <a href="{{ route('tiket.index', ['status' => $k]) }}" class="card relative border-t-4 {{ $garis }} p-4 transition hover:-translate-y-0.5">
            <div class="text-sm text-slate-500">{{ $label }}</div>
            <div class="mt-1 font-display text-3xl font-bold text-slate-900 tabular-nums">{{ $status[$k] ?? 0 }}</div>
            @unless ($loop->last)
                <span class="absolute -right-[13px] top-1/2 z-10 hidden h-6 w-6 -translate-y-1/2 place-items-center rounded-full border border-slate-200 bg-white text-slate-400 lg:grid" aria-hidden="true">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </span>
            @endunless
        </a>
    @endforeach
</div>

<div class="flex flex-wrap gap-2">
    @if (in_array($u->role, ['owner', 'kasir']))
        <a href="{{ route('tiket.create') }}" class="btn-primary">+ Tiket timbang baru</a>
    @endif
    @if (in_array($u->role, ['owner', 'kasir']))
        <a href="{{ route('sortasi.index') }}" class="btn-ghost">Antrean sortasi</a>
    @endif
    @if ($u->role === 'kasir')
        <a href="{{ route('kasir.index') }}" class="btn-primary">Antrean bayar</a>
        <a href="{{ route('tutup.index') }}" class="btn-ghost">{{ $sudahTutup ? 'Tutup kasir (sudah)' : 'Tutup kasir' }}</a>
    @endif
    @if ($u->role === 'owner')
        <a href="{{ route('laporan.index') }}" class="btn-ghost">Laporan</a>
        <a href="{{ route('pemeriksaan.index') }}" class="btn-ghost">Pemeriksaan</a>
    @endif
</div>
@endsection
