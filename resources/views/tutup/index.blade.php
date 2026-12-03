@extends('layouts.app')
@section('title', 'Tutup Kasir Harian')

@section('content')
@php
    $u = auth()->user();
    $awalOtomatis = $hitung['saldo_awal_otomatis'];
@endphp

@if ($u->role === 'kasir' && !$sudah)
<form method="POST" action="{{ route('tutup.store') }}" class="card p-5 mb-6 max-w-2xl"
      x-data="{
          awal: {{ (int) ($awalOtomatis ?? old('saldo_awal', 0)) }},
          tambahan: {{ (int) old('tambahan_kas', 0) }},
          tunai: {{ (int) $hitung['tunai_keluar'] }},
          bon: {{ (int) $hitung['bon_cair'] }},
          fisik: '{{ old('kas_fisik') }}',
          setoran: {{ (int) old('setoran', 0) }},
          toleransi: {{ (int) $toleransi }},
          batas: {{ (int) $batasLaci }},
          rp(n) { return (n < 0 ? '-' : '') + 'Rp ' + Math.abs(n).toLocaleString('id-ID') },
          get seharusnya() { return (Number(this.awal) || 0) + (Number(this.tambahan) || 0) - this.tunai - this.bon },
          get selisih() { return (Number(this.fisik) || 0) - this.seharusnya }
      }">
    @csrf
    <h2 class="font-semibold mb-1">Tutup kasir @tgl($hari)</h2>
    <p class="text-sm text-slate-600 mb-4">Hitung uang fisik di laci, lalu bandingkan dengan sistem.</p>

    <table class="w-full text-sm mb-4">
        <tr>
            <td class="py-1.5 text-slate-500">Saldo awal laci</td>
            <td class="py-1.5 text-right">
                @if ($adaSebelumnya)
                    <span x-text="rp(awal)"></span> <span class="text-xs text-slate-500">(dari tutup kasir sebelumnya)</span>
                @else
                    <input type="number" min="0" name="saldo_awal" x-model.number="awal" class="input !w-40 text-right">
                @endif
            </td>
        </tr>
        <tr><td class="py-1.5 text-slate-500">Tambahan kas dari pemilik</td><td class="py-1.5 text-right"><input type="number" min="0" name="tambahan_kas" x-model.number="tambahan" class="input !w-40 text-right"></td></tr>
        <tr><td class="py-1.5 text-slate-500">Pembayaran tunai ke petani</td><td class="py-1.5 text-right">− <span x-text="rp(tunai)"></span></td></tr>
        <tr><td class="py-1.5 text-slate-500">Bon cair (disetujui)</td><td class="py-1.5 text-right">− <span x-text="rp(bon)"></span></td></tr>
        <tr class="border-t"><td class="py-1.5 font-semibold">Kas seharusnya menurut sistem</td><td class="py-1.5 text-right font-semibold" x-text="rp(seharusnya)"></td></tr>
        <tr><td class="py-1.5 text-slate-500">Kas fisik (hasil hitung)</td><td class="py-1.5 text-right"><input type="number" min="0" name="kas_fisik" x-model="fisik" class="input !w-40 text-right" required></td></tr>
        <tr class="border-t-2">
            <td class="py-2 font-bold">Selisih</td>
            <td class="py-2 text-right text-xl font-bold" :class="selisih === 0 ? 'text-emerald-700' : (Math.abs(selisih) <= toleransi ? 'text-amber-600' : 'text-rose-600')" x-text="fisik === '' ? '-' : rp(selisih)"></td>
        </tr>
    </table>

    <div class="space-y-3">
        <div>
            <label class="label" :class="fisik !== '' && Math.abs(selisih) > toleransi ? 'text-rose-700' : ''"
                   x-text="fisik !== '' && Math.abs(selisih) > toleransi ? 'Catatan penyebab selisih (wajib)' : 'Catatan (opsional)'"></label>
            <input class="input" name="catatan" value="{{ old('catatan') }}"
                   :required="fisik !== '' && Math.abs(selisih) > toleransi">
        </div>
        <div>
            <label class="label">Setor kelebihan kas ke pemilik (Rp)</label>
            <input type="number" min="0" name="setoran" x-model.number="setoran" class="input">
            <p class="text-xs mt-1" :class="(Number(fisik) || 0) > batas ? 'text-amber-600' : 'text-slate-500'">
                Batas kas di laci: <span x-text="rp(batas)"></span><span x-show="(Number(fisik) || 0) > batas"> · kas melebihi batas, disarankan setor.</span>
            </p>
        </div>
    </div>

    <button class="btn-primary mt-4" onclick="return confirm('Tutup kasir hari ini? Setelah ditutup, transaksi hari ini tidak bisa ditambah atau dibatalkan.')">Tutup kasir</button>
</form>
@elseif ($sudah)
    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        Kasir hari ini sudah ditutup (selisih @rp($sudah->selisih)).
    </div>
@endif

<h2 class="font-semibold mb-2">Riwayat tutup kasir</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr>
            <th class="th">Tanggal</th><th class="th text-right">Saldo awal</th><th class="th text-right">Tunai keluar</th><th class="th text-right">Bon cair</th>
            <th class="th text-right">Seharusnya</th><th class="th text-right">Fisik</th><th class="th text-right">Selisih</th><th class="th">Catatan</th><th class="th">Review</th>
        </tr></thead>
        <tbody>
        @forelse ($data as $t)
            <tr>
                <td class="td whitespace-nowrap">@tgl($t->tanggal)<div class="text-xs text-slate-500">{{ $t->kasir->name }}</div></td>
                <td class="td text-right">@rp($t->saldo_awal + $t->tambahan_kas)</td>
                <td class="td text-right">@rp($t->tunai_keluar)</td>
                <td class="td text-right">@rp($t->bon_cair)</td>
                <td class="td text-right">@rp($t->kas_seharusnya)</td>
                <td class="td text-right">@rp($t->kas_fisik)</td>
                <td class="td text-right font-semibold {{ $t->selisih == 0 ? 'text-emerald-700' : (abs($t->selisih) <= $toleransi ? 'text-amber-600' : 'text-rose-600') }}">@rp($t->selisih)</td>
                <td class="td">{{ $t->catatan ?: '-' }}</td>
                <td class="td">
                    @if ($t->status === 'direview')
                        <span class="badge bg-emerald-100 text-emerald-800">Direview</span>
                        <div class="text-xs text-slate-500">{{ $t->peninjau?->name }}{{ $t->catatan_review ? ': ' . $t->catatan_review : '' }}</div>
                    @elseif ($u->role === 'owner')
                        <form method="POST" action="{{ route('tutup.review', $t) }}" class="flex gap-1">
                            @csrf
                            <input name="catatan_review" class="input !py-1 !text-xs w-32" placeholder="Catatan">
                            <button class="btn-primary !py-1 !px-2 !text-xs">Review</button>
                        </form>
                    @else
                        <span class="badge bg-amber-100 text-amber-800">Menunggu</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="9">Belum ada tutup kasir.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>
@endsection
