@extends('layouts.app')
@section('title', 'Indikator Kinerja (KPI)')

@section('content')
<form method="GET" class="flex flex-wrap gap-2 items-end mb-4">
    <div><label class="label">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="input"></div>
    <button class="btn-ghost">Hitung</button>
</form>

<p class="text-sm text-slate-500 mb-4">Target di bawah adalah contoh dari laporan (Tabel 7). Sesuaikan setelah data baseline terkumpul.</p>

@php
    $kartu = [
        ['Selisih kas harian', $tutup->count() ? $hariSelisih . ' dari ' . $tutup->count() . ' hari di atas toleransi' : 'Belum ada tutup kasir', 'Target: 0 / di bawah toleransi (' . \App\Support\Fmt::rp($toleransi) . ')', $tutup->count() ? ($hariSelisih === 0) : null],
        ['Kesalahan per 100 transaksi', $per100 . ' (' . $koreksi . ' nota dibatalkan)', 'Target: kurang dari 1', $per100 < 1],
        ['Waktu proses kasir (tara → nota)', $rata === null ? 'Belum ada data' : $rata . ' menit rata-rata · ' . $di5 . '% di bawah 5 menit', 'Target: kurang dari 5 menit', $rata === null ? null : $rata < 5],
        ['Kelengkapan nota & tiket timbang', $kelengkapan === null ? 'Belum ada data' : $kelengkapan . '%', 'Target: 100%', $kelengkapan === null ? null : $kelengkapan >= 100],
        ['Saldo bon macet', \App\Support\Fmt::rp($macet) . ' dari saldo ' . \App\Support\Fmt::rp($saldoBon) . ' (' . $persenMacet . '%)', 'Target: di bawah batas yang ditetapkan', $macet === 0 ? true : null],
    ];
@endphp

<div class="grid md:grid-cols-2 gap-3 mb-6">
    @foreach ($kartu as [$nama, $nilai, $target, $ok])
        <div class="card p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="text-sm font-semibold">{{ $nama }}</div>
                @if ($ok === true) <span class="badge bg-emerald-100 text-emerald-800">Tercapai</span>
                @elseif ($ok === false) <span class="badge bg-rose-100 text-rose-800">Belum</span>
                @else <span class="badge bg-slate-100 text-slate-500">–</span> @endif
            </div>
            <div class="mt-1 text-lg font-bold">{{ $nilai }}</div>
            <div class="text-xs text-slate-500">{{ $target }}</div>
        </div>
    @endforeach
    <div class="card p-4">
        <div class="text-sm font-semibold">Waktu penyusunan laporan bulanan</div>
        <div class="mt-1 text-lg font-bold">Otomatis</div>
        <div class="text-xs text-slate-500">Laporan dihitung langsung dari transaksi, tinggal buka menu Laporan.</div>
    </div>
</div>

<h2 class="font-semibold mb-2">Selisih kas per hari</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Tanggal</th><th class="th text-right">Seharusnya</th><th class="th text-right">Fisik</th><th class="th text-right">Selisih</th></tr></thead>
        <tbody>
        @forelse ($tutup as $t)
            <tr>
                <td class="td">@tgl($t->tanggal)</td>
                <td class="td text-right">@rp($t->kas_seharusnya)</td>
                <td class="td text-right">@rp($t->kas_fisik)</td>
                <td class="td text-right font-semibold {{ abs($t->selisih) > $toleransi ? 'text-rose-600' : 'text-emerald-700' }}">@rp($t->selisih)</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="4">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
