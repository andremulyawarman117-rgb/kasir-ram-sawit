@extends('layouts.app')
@section('title', 'Harga Harian TBS')

@section('content')
<div class="grid lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('harga.store') }}" class="card p-5 space-y-4 lg:col-span-1 self-start">
        @csrf
        <h2 class="font-semibold">Tetapkan harga</h2>
        <div>
            <label class="label">Tanggal berlaku</label>
            <input type="date" name="tanggal" class="input" value="{{ old('tanggal', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required>
        </div>
        <div>
            <label class="label">Harga per kg (Rp)</label>
            <input type="number" name="harga_per_kg" class="input" min="1" value="{{ old('harga_per_kg', $hariIni?->harga_per_kg) }}" required>
            <p class="text-xs text-slate-500 mt-1">Acuan: harga penetapan provinsi (Permentan 13/2024, Pergub Riau 77/2020), ditambah ongkos &amp; margin ram.</p>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="kunci" value="1" checked> Kunci harga sekarang</label>
        <button class="btn-primary w-full">Simpan</button>
    </form>

    <div class="lg:col-span-2 space-y-5">
        <div class="card overflow-x-auto">
            <table class="min-w-full">
                <thead><tr><th class="th">Tanggal</th><th class="th text-right">Harga/kg</th><th class="th">Status</th><th class="th">Ditetapkan</th><th class="th"></th></tr></thead>
                <tbody>
                @forelse ($data as $h)
                    <tr>
                        <td class="td">@tgl($h->tanggal)</td>
                        <td class="td text-right font-semibold">@rp($h->harga_per_kg)</td>
                        <td class="td"><span class="badge {{ $h->terkunci ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $h->terkunci ? 'Terkunci' : 'Belum dikunci' }}</span></td>
                        <td class="td">{{ $h->penetap?->name }}</td>
                        <td class="td">
                            @if ($h->terkunci)
                                <form method="POST" action="{{ route('harga.buka', $h) }}" class="flex gap-1">
                                    @csrf
                                    <input name="alasan" placeholder="Alasan buka kunci" class="input !py-1 !text-xs w-40" required minlength="5">
                                    <button class="btn-ghost !py-1 !px-2 !text-xs">Buka</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="td text-center text-slate-500" colspan="5">Belum ada harga.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card overflow-x-auto">
            <div class="px-4 pt-3 font-semibold text-sm">Riwayat perubahan harga</div>
            <table class="min-w-full mt-2">
                <thead><tr><th class="th">Waktu</th><th class="th">Tanggal harga</th><th class="th">Aksi</th><th class="th text-right">Lama</th><th class="th text-right">Baru</th><th class="th">Oleh</th><th class="th">Alasan</th></tr></thead>
                <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td class="td whitespace-nowrap">{{ $r->created_at->format('d/m H:i') }}</td>
                        <td class="td">@tgl($r->tanggal)</td>
                        <td class="td">{{ str_replace('_', ' ', $r->aksi) }}</td>
                        <td class="td text-right">{{ $r->harga_lama ? \App\Support\Fmt::rp($r->harga_lama) : '-' }}</td>
                        <td class="td text-right">{{ $r->harga_baru ? \App\Support\Fmt::rp($r->harga_baru) : '-' }}</td>
                        <td class="td">{{ $r->user?->name }}</td>
                        <td class="td">{{ $r->alasan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td class="td text-center text-slate-500" colspan="7">Belum ada riwayat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
