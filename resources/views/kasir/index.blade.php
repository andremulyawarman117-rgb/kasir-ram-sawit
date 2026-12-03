@extends('layouts.app')
@section('title', 'Kasir / Pembayaran')

@section('content')
@if ($sudahTutup)
    <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">Kasir hari ini sudah ditutup, pembayaran baru tidak bisa dibuat.</div>
@endif

<h2 class="font-semibold mb-2">Antrean bayar</h2>
<div class="card overflow-x-auto mb-6">
    <table class="min-w-full">
        <thead><tr><th class="th">Tiket</th><th class="th">Petani</th><th class="th text-right">Netto</th><th class="th text-right">Potongan sortasi</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($antrian as $t)
            <tr>
                <td class="td">{{ $t->nomor }}</td>
                <td class="td">{{ $t->petani->nama }}</td>
                <td class="td text-right">@kg($t->netto)</td>
                <td class="td text-right">{{ \App\Support\Fmt::num($t->sortasi?->total_persen ?? 0, 2) }}%</td>
                <td class="td text-right"><a class="btn-primary !py-1" href="{{ route('kasir.form', $t) }}">Bayar</a></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="5">Tidak ada yang menunggu dibayar.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2 class="font-semibold mb-2">Nota terakhir</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Nota</th><th class="th">Petani</th><th class="th text-right">Total dibayar</th><th class="th">Metode</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($terakhir as $n)
            <tr>
                <td class="td"><a class="text-emerald-700 hover:underline" href="{{ route('nota.show', $n) }}">{{ $n->nomor_nota }}</a></td>
                <td class="td">{{ $n->tiket->petani->nama }}</td>
                <td class="td text-right">@rp($n->total_dibayar)</td>
                <td class="td capitalize">{{ $n->metode }}</td>
                <td class="td text-right"><a class="text-slate-600 hover:underline" target="_blank" href="{{ route('nota.cetak', $n) }}">Cetak</a></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="5">Belum ada nota.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
