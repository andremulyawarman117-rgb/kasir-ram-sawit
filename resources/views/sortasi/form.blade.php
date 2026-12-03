@extends('layouts.app')
@section('title', 'Sortasi ' . $tiket->nomor)

@section('content')
@php
    $persenKategori = $kategori->pluck('persen', 'id')->map(fn ($v) => (float) $v);
    $awal = collect(old('kategori', $terpilih))->map(fn ($v) => (int) $v)->values();
@endphp

<div class="card p-4 mb-4 max-w-xl text-sm">
    <div class="font-semibold">{{ $tiket->petani->nama }} · {{ $tiket->kendaraan?->plat ?: 'tanpa plat' }}</div>
    <div class="text-slate-500">Netto timbang: <b>@kg($tiket->netto)</b></div>
</div>

<form method="POST" action="{{ route('sortasi.store', $tiket) }}" class="card p-5 max-w-xl space-y-4"
      x-data="{ pilih: {{ $awal->toJson() }}, persen: {{ $persenKategori->toJson() }}, netto: {{ (int) $tiket->netto }},
                get total() { return this.pilih.reduce((a, id) => a + (this.persen[id] || 0), 0) },
                get kg() { return Math.floor((this.netto * Math.round(this.total * 100) + 5000) / 10000) } }">
    @csrf

    <div>
        <div class="label">Centang kategori yang ditemukan</div>
        <div class="space-y-1">
            @foreach ($kategori as $k)
                <label class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                    <span class="flex items-center gap-2">
                        <input type="checkbox" name="kategori[]" value="{{ $k->id }}" x-model.number="pilih">
                        {{ $k->nama }}
                    </span>
                    <span class="text-slate-500">{{ \App\Support\Fmt::num($k->persen, 2) }}%</span>
                </label>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 mt-1">Tidak ada yang dicentang = mutu sesuai, tanpa potongan.</p>
    </div>

    <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3">
        <div class="text-xs text-emerald-700">Total potongan</div>
        <div class="text-2xl font-bold text-emerald-800"><span x-text="total.toFixed(2).replace('.', ',')"></span>%</div>
        <div class="text-xs text-emerald-700">≈ <span x-text="kg.toLocaleString('id-ID')"></span> kg dari netto <span x-text="netto.toLocaleString('id-ID')"></span> kg</div>
    </div>

    <div><label class="label">Catatan</label><input class="input" name="catatan" value="{{ old('catatan', $tiket->sortasi?->catatan) }}"></div>

    <div class="flex gap-2">
        <button class="btn-primary">Simpan sortasi</button>
        <a class="btn-ghost" href="{{ route('sortasi.index') }}">Batal</a>
    </div>
</form>
@endsection
