@extends('layouts.app')
@section('title', 'Tiket Timbang Baru')

@section('content')
<form method="POST" action="{{ route('tiket.store') }}" class="card p-5 max-w-xl space-y-4"
      x-data="{ petani: '{{ old('petani_id') }}' }">
    @csrf
    <p class="text-sm text-slate-600">Langkah 1: timbang truk bermuatan (bruto). Tara diisi nanti setelah bongkar muatan.</p>

    <div>
        <label class="label">Petani / pengepul</label>
        <select class="input" name="petani_id" x-model="petani" required>
            <option value="">- pilih -</option>
            @foreach ($petani as $p)
                <option value="{{ $p->id }}">{{ $p->kode }} · {{ $p->nama }}</option>
            @endforeach
        </select>
        <a href="{{ route('petani.create') }}" class="text-xs text-emerald-700 hover:underline">Petani belum terdaftar? Tambah dulu</a>
    </div>

    <div>
        <label class="label">Kendaraan</label>
        <select class="input" name="kendaraan_id">
            <option value="">- tidak dicatat -</option>
            @foreach ($kendaraan as $k)
                <option value="{{ $k->id }}" @selected(old('kendaraan_id') == $k->id)>{{ $k->plat }}{{ $k->petani ? ' · ' . $k->petani->nama : '' }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="label">Bruto (kg)</label>
        <input class="input" type="number" min="1" name="bruto" value="{{ old('bruto') }}" required inputmode="numeric">
    </div>

    <div>
        <label class="label">Catatan</label>
        <input class="input" name="catatan" value="{{ old('catatan') }}">
    </div>

    <div class="flex gap-2">
        <button class="btn-primary">Terbitkan tiket</button>
        <a class="btn-ghost" href="{{ route('tiket.index') }}">Batal</a>
    </div>
</form>
@endsection
