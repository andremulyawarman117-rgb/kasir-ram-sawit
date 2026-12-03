@extends('layouts.app')
@section('title', 'Laporan ' . ucfirst($jenis))

@section('content')
<form method="GET" class="flex flex-wrap gap-2 items-end mb-4">
    <div>
        <label class="label">Jenis</label>
        <select name="jenis" class="input">
            @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $k => $l)
                <option value="{{ $k }}" @selected($jenis === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div><label class="label">Tanggal acuan</label><input type="date" name="tanggal" value="{{ $acuan->toDateString() }}" class="input"></div>
    <button class="btn-ghost">Tampilkan</button>
    <a class="btn-ghost" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">Unduh CSV</a>
</form>

<div class="text-sm text-slate-500 mb-3">Periode: @tgl($d1) @if ($d1 !== $d2) – @tgl($d2) @endif</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <div class="card p-4"><div class="text-xs text-slate-500">Transaksi</div><div class="text-2xl font-bold">{{ $total['transaksi'] }}</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Tonase netto bayar</div><div class="text-2xl font-bold">@kg($total['netto_bayar'])</div><div class="text-xs text-slate-500">potongan sortasi @kg($total['potongan_kg'])</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Nilai pembelian</div><div class="text-xl font-bold">@rp($total['nilai'])</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Rata-rata harga / kg</div><div class="text-xl font-bold">@rp($total['rata_harga'])</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Potongan bon</div><div class="text-xl font-bold">@rp($total['bon'])</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Potongan lain</div><div class="text-xl font-bold">@rp($total['lain'])</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Total dibayar</div><div class="text-xl font-bold">@rp($total['dibayar'])</div><div class="text-xs text-slate-500">tunai @rp($total['tunai']) · transfer @rp($total['transfer'])</div></div>
    <div class="card p-4"><div class="text-xs text-slate-500">Bon baru cair / saldo bon total</div><div class="text-base font-bold">@rp($bonBaru)</div><div class="text-xs text-slate-500">saldo semua petani @rp($saldoBonTotal)</div></div>
</div>

@if ($jenis !== 'harian')
<h2 class="font-semibold mb-2">Per hari</h2>
<div class="card overflow-x-auto mb-6">
    <table class="min-w-full">
        <thead><tr><th class="th">Tanggal</th><th class="th text-right">Transaksi</th><th class="th text-right">Netto bayar</th><th class="th text-right">Rata-rata harga</th><th class="th text-right">Nilai pembelian</th><th class="th text-right">Dibayar</th></tr></thead>
        <tbody>
        @forelse ($perHari as $tgl => $h)
            <tr>
                <td class="td">@tgl($tgl)</td>
                <td class="td text-right">{{ $h['transaksi'] }}</td>
                <td class="td text-right">@kg($h['netto_bayar'])</td>
                <td class="td text-right">@rp($h['rata_harga'])</td>
                <td class="td text-right">@rp($h['nilai'])</td>
                <td class="td text-right">@rp($h['dibayar'])</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="6">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif

<h2 class="font-semibold mb-2">Per petani / pengepul</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Petani</th><th class="th text-right">Transaksi</th><th class="th text-right">Netto bayar</th><th class="th text-right">Nilai pembelian</th><th class="th text-right">Potongan bon</th><th class="th text-right">Dibayar</th></tr></thead>
        <tbody>
        @forelse ($perPetani as $p)
            <tr>
                <td class="td">{{ $p['nama'] }} <span class="text-xs text-slate-400">{{ $p['kode'] }}</span></td>
                <td class="td text-right">{{ $p['transaksi'] }}</td>
                <td class="td text-right">@kg($p['netto_bayar'])</td>
                <td class="td text-right">@rp($p['nilai'])</td>
                <td class="td text-right">@rp($p['bon'])</td>
                <td class="td text-right">@rp($p['dibayar'])</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="6">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
