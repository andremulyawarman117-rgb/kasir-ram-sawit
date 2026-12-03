@extends('layouts.app')
@section('title', 'Tiket ' . $tiket->nomor)

@section('content')
@php
    $u = auth()->user();
    $bolehUbah = in_array($tiket->status, ['menunggu_tara', 'menunggu_sortasi']) || ($u->role === 'owner' && $tiket->status === 'menunggu_bayar');
    $bolehBatal = $u->role === 'owner'
        ? in_array($tiket->status, ['menunggu_tara', 'menunggu_sortasi', 'menunggu_bayar'])
        : in_array($tiket->status, ['menunggu_tara', 'menunggu_sortasi']);
    $nota = $tiket->pembayarans->firstWhere('status', 'sah');
@endphp

<div class="grid md:grid-cols-2 gap-4 mb-5">
    <div class="card p-5 space-y-1 text-sm">
        <div class="flex items-center justify-between">
            <div class="font-semibold text-base">{{ $tiket->nomor }}</div>
            <span class="badge {{ \App\Models\TiketTimbang::WARNA[$tiket->status] }}">{{ $tiket->status_label }}</span>
        </div>
        <div>Tanggal: @tgl($tiket->tanggal)</div>
        <div>Petani: <a class="text-emerald-700 hover:underline" href="{{ in_array($u->role, ['owner','kasir']) ? route('petani.show', $tiket->petani) : '#' }}">{{ $tiket->petani->nama }}</a></div>
        <div>Kendaraan: {{ $tiket->kendaraan?->plat ?: '-' }}</div>
        <div>Operator timbang: {{ $tiket->operator->name }}</div>
        @if ($tiket->catatan) <div>Catatan: {{ $tiket->catatan }}</div> @endif
        @if ($tiket->alasan_batal) <div class="text-rose-600">Alasan batal: {{ $tiket->alasan_batal }}</div> @endif
    </div>

    <div class="card p-5 text-sm">
        <table class="w-full">
            <tr><td class="py-1 text-slate-500">Bruto</td><td class="py-1 text-right">@kg($tiket->bruto)</td></tr>
            <tr><td class="py-1 text-slate-500">Tara</td><td class="py-1 text-right">{{ $tiket->tara ? \App\Support\Fmt::kg($tiket->tara) : '-' }}</td></tr>
            <tr class="border-t"><td class="py-1 font-semibold">Netto</td><td class="py-1 text-right font-bold text-lg">{{ $tiket->netto ? \App\Support\Fmt::kg($tiket->netto) : '-' }}</td></tr>
        </table>
        @if ($tiket->tara_at) <div class="text-xs text-slate-500 mt-1">Tara selesai {{ $tiket->tara_at->format('H:i') }}</div> @endif
    </div>
</div>

<div class="card p-5 mb-5 text-sm">
    <div class="font-semibold mb-2">Sortasi</div>
    @if ($tiket->sortasi)
        <div class="mb-2">Total potongan: <b>{{ \App\Support\Fmt::num($tiket->sortasi->total_persen, 2) }}%</b> · oleh {{ $tiket->sortasi->petugas->name }}</div>
        @forelse ($tiket->sortasi->items as $i)
            <span class="badge bg-slate-100 mr-1">{{ $i->nama }} ({{ \App\Support\Fmt::num($i->persen, 2) }}%)</span>
        @empty
            <span class="text-slate-500">Mutu sesuai, tanpa potongan.</span>
        @endforelse
        @if ($tiket->sortasi->catatan) <div class="mt-2 text-slate-600">Catatan: {{ $tiket->sortasi->catatan }}</div> @endif
    @else
        <span class="text-slate-500">Belum disortasi.</span>
    @endif
</div>

@if ($tiket->pembayarans->count())
<div class="card p-5 mb-5 text-sm">
    <div class="font-semibold mb-2">Nota</div>
    @foreach ($tiket->pembayarans as $p)
        <div class="flex items-center justify-between py-1">
            <a class="text-emerald-700 hover:underline" href="{{ in_array($u->role, ['owner','kasir']) ? route('nota.show', $p) : '#' }}">{{ $p->nomor_nota }}</a>
            <span>@rp($p->total_dibayar)</span>
            <span class="badge {{ $p->status === 'sah' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $p->status }}</span>
        </div>
    @endforeach
</div>
@endif

<div class="flex flex-wrap gap-2 items-start">
    @if ($bolehUbah && in_array($u->role, ['owner', 'kasir']))
        <a class="btn-primary" href="{{ route('tiket.edit', $tiket) }}">{{ $tiket->tara ? 'Koreksi berat' : 'Isi tara' }}</a>
    @endif
    @if (in_array($tiket->status, ['menunggu_sortasi', 'menunggu_bayar']) && in_array($u->role, ['owner', 'kasir']))
        <a class="btn-ghost" href="{{ route('sortasi.form', $tiket) }}">{{ $tiket->sortasi ? 'Ubah sortasi' : 'Input sortasi' }}</a>
    @endif
    @if ($tiket->status === 'menunggu_bayar' && $u->role === 'kasir')
        <a class="btn-primary" href="{{ route('kasir.form', $tiket) }}">Proses pembayaran</a>
    @endif
    @if ($bolehBatal && in_array($u->role, ['owner', 'kasir']))
        <form method="POST" action="{{ route('tiket.batal', $tiket) }}" class="flex gap-2" onsubmit="return confirm('Batalkan tiket ini?')">
            @csrf
            <input name="alasan" class="input w-56" placeholder="Alasan batal" required minlength="5">
            <button class="btn-danger">Batalkan</button>
        </form>
    @endif
</div>
@endsection
