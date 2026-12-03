@extends('layouts.app')
@section('title', 'Pemeriksaan & Rekonsiliasi')

@section('content')
@php $u = auth()->user(); @endphp

{{-- Rekonsiliasi --}}
<h2 class="font-semibold mb-2">Rekonsiliasi tiket timbang dengan nota</h2>
<div class="grid md:grid-cols-3 gap-3 mb-6">
    <div class="card p-4">
        <div class="text-sm font-semibold">Tiket lunas tanpa nota sah</div>
        <div class="text-2xl font-bold {{ $lunasTanpaNota->count() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $lunasTanpaNota->count() }}</div>
        @foreach ($lunasTanpaNota as $t) <div class="text-xs"><a class="text-emerald-700 hover:underline" href="{{ route('tiket.show', $t) }}">{{ $t->nomor }}</a> · {{ $t->petani->nama }}</div> @endforeach
    </div>
    <div class="card p-4">
        <div class="text-sm font-semibold">Nomor nota yang loncat</div>
        <div class="text-2xl font-bold {{ count($loncat) ? 'text-rose-600' : 'text-emerald-700' }}">{{ count($loncat) }}</div>
        @foreach ($loncat as $l) <div class="text-xs">{{ $l }}</div> @endforeach
    </div>
    <div class="card p-4">
        <div class="text-sm font-semibold">Nota yang hitungannya tidak cocok</div>
        <div class="text-2xl font-bold {{ $tidakCocok->count() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $tidakCocok->count() }}</div>
        @foreach ($tidakCocok as $n) <div class="text-xs"><a class="text-emerald-700 hover:underline" href="{{ route('nota.show', $n) }}">{{ $n->nomor_nota }}</a></div> @endforeach
    </div>
</div>

{{-- Sampel --}}
<div class="flex flex-wrap items-end justify-between gap-3 mb-2">
    <h2 class="font-semibold">Audit sampel mingguan ({{ $nota->count() }} nota sah, minggu @tgl($d1) – @tgl($d2))</h2>
    <form method="GET" class="flex gap-2 items-end">
        <input type="date" name="tanggal" value="{{ $acuan->toDateString() }}" class="input">
        <input type="hidden" name="seed" value="{{ $seed }}">
        <button class="btn-ghost">Ganti minggu</button>
        <a class="btn-ghost" href="{{ route('pemeriksaan.index', ['tanggal' => $acuan->toDateString(), 'seed' => $seed + 1]) }}">Acak ulang</a>
    </form>
</div>

<div class="space-y-3 mb-8">
    @forelse ($sampel as $n)
        @php
            $hit = \App\Services\Kalkulator::hitung($n->netto, $n->persen_sortasi, $n->harga_per_kg, $n->potongan_bon, $n->potongan_lain);
            $cocok = $hit['total_dibayar'] === (int) $n->total_dibayar && (int) $n->netto === (int) $n->tiket->netto;
        @endphp
        <div class="card p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('nota.show', $n) }}">{{ $n->nomor_nota }}</a>
                    <span class="text-sm text-slate-500">· {{ $n->tiket->nomor }} · {{ $n->tiket->petani->nama }} · @tgl($n->tanggal)</span>
                </div>
                <span class="badge {{ $cocok ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">Hitung ulang: {{ $cocok ? 'cocok' : 'TIDAK COCOK' }}</span>
            </div>
            <div class="text-sm text-slate-600 mt-1">
                Netto @kg($n->netto) − sortasi @kg($n->potongan_sortasi_kg) = @kg($n->netto_bayar) × @rp($n->harga_per_kg) = @rp($n->nilai_pembelian);
                bon @rp($n->potongan_bon), lain @rp($n->potongan_lain) → <b>@rp($n->total_dibayar)</b>
                @unless ($cocok) <span class="text-rose-600">(hitung ulang: @rp($hit['total_dibayar']))</span> @endunless
            </div>

            @foreach ($n->pemeriksaans as $p)
                <div class="text-xs mt-1 {{ $p->hasil === 'sesuai' ? 'text-emerald-700' : 'text-rose-600' }}">
                    ✔ {{ $p->pemeriksa->name }} ({{ $p->created_at->format('d/m H:i') }}): {{ str_replace('_', ' ', $p->hasil) }}{{ $p->catatan ? ' – ' . $p->catatan : '' }}
                </div>
            @endforeach

            @if ($u->role === 'owner')
                <form method="POST" action="{{ route('pemeriksaan.store') }}" class="mt-2 flex flex-wrap gap-2 items-center">
                    @csrf
                    <input type="hidden" name="pembayaran_id" value="{{ $n->id }}">
                    <select name="hasil" class="input !w-36 !py-1">
                        <option value="sesuai">Sesuai</option>
                        <option value="tidak_sesuai">Tidak sesuai</option>
                    </select>
                    <input name="catatan" class="input !py-1 flex-1 min-w-[10rem]" placeholder="Catatan temuan (wajib kalau tidak sesuai)">
                    <button class="btn-primary !py-1">Simpan</button>
                </form>
            @endif
        </div>
    @empty
        <div class="card p-4 text-sm text-slate-500">Tidak ada nota sah di minggu ini.</div>
    @endforelse
</div>

<h2 class="font-semibold mb-2">Hasil pemeriksaan terakhir</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Waktu</th><th class="th">Nota</th><th class="th">Hasil</th><th class="th">Catatan</th><th class="th">Pemeriksa</th></tr></thead>
        <tbody>
        @forelse ($riwayat as $p)
            <tr>
                <td class="td">{{ $p->created_at->format('d/m H:i') }}</td>
                <td class="td">{{ $p->pembayaran->nomor_nota }}</td>
                <td class="td"><span class="badge {{ $p->hasil === 'sesuai' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ str_replace('_', ' ', $p->hasil) }}</span></td>
                <td class="td">{{ $p->catatan ?: '-' }}</td>
                <td class="td">{{ $p->pemeriksa->name }}</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="5">Belum ada pemeriksaan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
