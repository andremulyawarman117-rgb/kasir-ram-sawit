@extends('layouts.app')
@section('title', $petani->nama)

@section('content')
<div class="grid md:grid-cols-3 gap-4 mb-6">
    <div class="card p-4 md:col-span-2">
        <div class="text-xs text-slate-500">{{ $petani->kode }} · {{ ucfirst($petani->tipe) }}</div>
        <div class="mt-1 text-sm">Telepon: {{ $petani->telepon ?: '-' }}</div>
        <div class="text-sm">Alamat: {{ $petani->alamat ?: '-' }}</div>
        <div class="text-sm mt-2">Kendaraan:
            @forelse ($petani->kendaraan as $k)
                <span class="badge bg-slate-100">{{ $k->plat }}</span>
            @empty -
            @endforelse
        </div>
        <a class="inline-block mt-3 text-sm text-emerald-700 hover:underline" href="{{ route('petani.edit', $petani) }}">Ubah data</a>
    </div>
    <div class="card p-4">
        <div class="text-xs text-slate-500">Saldo bon</div>
        <div class="text-2xl font-bold {{ $petani->saldoBon() > 0 ? 'text-amber-600' : 'text-slate-800' }}">@rp($petani->saldoBon())</div>
        <div class="text-xs text-slate-500 mt-1">Batas: @rp($petani->batas_bon)</div>
        @if ($petani->bonMacet() > 0)
            <div class="text-xs text-rose-600 mt-1">Macet (lewat tempo): @rp($petani->bonMacet())</div>
        @endif
    </div>
</div>

<h2 class="font-semibold mb-2">Tiket terakhir</h2>
<div class="card overflow-x-auto mb-6">
    <table class="min-w-full">
        <thead><tr><th class="th">Tiket</th><th class="th">Tanggal</th><th class="th text-right">Netto</th><th class="th">Status</th></tr></thead>
        <tbody>
        @forelse ($tikets as $t)
            <tr>
                <td class="td"><a class="text-emerald-700 hover:underline" href="{{ route('tiket.show', $t) }}">{{ $t->nomor }}</a></td>
                <td class="td">@tgl($t->tanggal)</td>
                <td class="td text-right">{{ $t->netto ? \App\Support\Fmt::kg($t->netto) : '-' }}</td>
                <td class="td"><span class="badge {{ \App\Models\TiketTimbang::WARNA[$t->status] }}">{{ $t->status_label }}</span></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="4">Belum ada tiket.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2 class="font-semibold mb-2">Riwayat bon</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Tanggal</th><th class="th">Jenis</th><th class="th text-right">Jumlah</th><th class="th">Status</th><th class="th">Keterangan</th></tr></thead>
        <tbody>
        @forelse ($bons as $b)
            <tr>
                <td class="td">@tgl($b->created_at)</td>
                <td class="td capitalize">{{ $b->jenis }}</td>
                <td class="td text-right">@rp($b->jumlah)</td>
                <td class="td">{{ ucfirst($b->status) }}</td>
                <td class="td">{{ $b->keterangan ?: '-' }}</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="5">Belum ada bon.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
