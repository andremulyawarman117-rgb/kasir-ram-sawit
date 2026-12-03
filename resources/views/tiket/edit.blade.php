@extends('layouts.app')
@section('title', 'Timbang ' . $tiket->nomor)

@section('content')
<div class="card p-4 mb-4 max-w-xl text-sm">
    <div class="font-semibold">{{ $tiket->petani->nama }} <span class="text-slate-500 font-normal">· {{ $tiket->kendaraan?->plat ?: 'tanpa plat' }}</span></div>
    <div class="text-slate-500">Status: {{ $tiket->status_label }}</div>
</div>

<form method="POST" action="{{ route('tiket.update', $tiket) }}" class="card p-5 max-w-xl space-y-4"
      x-data="{ bruto: {{ (int) old('bruto', $tiket->bruto) }}, tara: '{{ old('tara', $tiket->tara) }}' }">
    @csrf @method('PUT')

    <div>
        <label class="label">Bruto (kg), truk bermuatan</label>
        <input class="input" type="number" min="1" name="bruto" x-model.number="bruto" required inputmode="numeric">
    </div>
    <div>
        <label class="label">Tara (kg), truk kosong setelah bongkar</label>
        <input class="input" type="number" min="1" name="tara" x-model.number="tara" inputmode="numeric" autofocus>
    </div>

    <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3">
        <div class="text-xs text-emerald-700">Netto = bruto − tara</div>
        <div class="text-2xl font-bold text-emerald-800" x-text="(tara && bruto > tara) ? (bruto - tara).toLocaleString('id-ID') + ' kg' : '-'"></div>
        <div class="text-xs text-rose-600" x-show="tara && bruto <= tara">Tara harus lebih kecil dari bruto.</div>
    </div>

    <div><label class="label">Catatan</label><input class="input" name="catatan" value="{{ old('catatan', $tiket->catatan) }}"></div>

    <p class="text-xs text-slate-500">Setiap perubahan berat tercatat di log audit.</p>

    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a class="btn-ghost" href="{{ route('tiket.show', $tiket) }}">Batal</a>
    </div>
</form>
@endsection
