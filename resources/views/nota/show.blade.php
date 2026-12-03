@extends('layouts.app')
@section('title', 'Nota ' . $nota->nomor_nota)

@section('content')
@php $u = auth()->user(); @endphp

<div class="card p-5 max-w-2xl text-sm mb-4">
    <div class="flex items-center justify-between mb-3">
        <div>
            <div class="font-semibold text-base">{{ $nota->nomor_nota }}</div>
            <div class="text-slate-500">Tiket <a class="text-emerald-700 hover:underline" href="{{ route('tiket.show', $nota->tiket) }}">{{ $nota->tiket->nomor }}</a> · {{ $nota->dibayar_at->format('d/m/Y H:i') }}</div>
        </div>
        <span class="badge {{ $nota->status === 'sah' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $nota->status }}</span>
    </div>

    <div class="mb-3">{{ $nota->tiket->petani->nama }} · {{ $nota->tiket->kendaraan?->plat ?: 'tanpa plat' }}</div>

    <table class="w-full">
        <tr><td class="py-1 text-slate-500">Bruto − Tara</td><td class="py-1 text-right">@kg($nota->tiket->bruto) − @kg($nota->tiket->tara)</td></tr>
        <tr><td class="py-1 text-slate-500">Netto</td><td class="py-1 text-right">@kg($nota->netto)</td></tr>
        <tr><td class="py-1 text-slate-500">Potongan sortasi {{ \App\Support\Fmt::num($nota->persen_sortasi, 2) }}%
            @foreach ($nota->tiket->sortasi?->items ?? [] as $i) <span class="badge bg-slate-100">{{ $i->nama }}</span> @endforeach
        </td><td class="py-1 text-right">− @kg($nota->potongan_sortasi_kg)</td></tr>
        <tr class="border-t"><td class="py-1 text-slate-500">Netto bayar</td><td class="py-1 text-right">@kg($nota->netto_bayar)</td></tr>
        <tr><td class="py-1 text-slate-500">Harga per kg</td><td class="py-1 text-right">@rp($nota->harga_per_kg)</td></tr>
        <tr class="border-t"><td class="py-1 font-medium">Nilai pembelian</td><td class="py-1 text-right font-medium">@rp($nota->nilai_pembelian)</td></tr>
        <tr><td class="py-1 text-slate-500">Potongan bon</td><td class="py-1 text-right">− @rp($nota->potongan_bon)</td></tr>
        <tr><td class="py-1 text-slate-500">Potongan lain {{ $nota->ket_potongan_lain ? '(' . $nota->ket_potongan_lain . ')' : '' }}</td><td class="py-1 text-right">− @rp($nota->potongan_lain)</td></tr>
        <tr class="border-t-2"><td class="py-2 font-bold">Total dibayar</td><td class="py-2 text-right text-xl font-bold">@rp($nota->total_dibayar)</td></tr>
    </table>

    <div class="mt-3 text-slate-500">
        Metode: {{ ucfirst($nota->metode) }}{{ $nota->bukti_transfer ? ' · ref ' . $nota->bukti_transfer : '' }} · Kasir: {{ $nota->kasir->name }}
        @if ($nota->tutup_kasir_id) · masuk tutup kasir @tgl($nota->tutupKasir->tanggal) @endif
    </div>
    @if ($nota->alasan_batal) <div class="mt-2 text-rose-600">Dibatalkan: {{ $nota->alasan_batal }}</div> @endif
</div>

<div class="flex flex-wrap gap-2 items-start">
    <a class="btn-ghost" target="_blank" href="{{ route('nota.cetak', $nota) }}">Cetak nota</a>

    @if ($u->role === 'owner' && $nota->status === 'sah' && !$nota->tutup_kasir_id)
        <form method="POST" action="{{ route('nota.batal', $nota) }}" class="flex gap-2" onsubmit="return confirm('Batalkan nota ini? Tiket akan kembali ke antrean kasir.')">
            @csrf
            <input name="alasan" class="input w-64" placeholder="Alasan pembatalan nota" required minlength="5">
            <button class="btn-danger">Batalkan nota</button>
        </form>
    @endif
</div>
@endsection
