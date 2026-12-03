@extends('layouts.app')
@section('title', $petani->exists ? 'Ubah Petani' : 'Petani Baru')

@section('content')
<form method="POST" action="{{ $petani->exists ? route('petani.update', $petani) : route('petani.store') }}" class="card p-5 max-w-xl space-y-4">
    @csrf
    @if ($petani->exists) @method('PUT') @endif

    <div>
        <label class="label">Nama</label>
        <input class="input" name="nama" value="{{ old('nama', $petani->nama) }}" required>
    </div>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="label">Tipe</label>
            <select class="input" name="tipe">
                @foreach (['petani' => 'Petani', 'pengepul' => 'Pengepul'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('tipe', $petani->tipe) === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Telepon</label>
            <input class="input" name="telepon" value="{{ old('telepon', $petani->telepon) }}">
        </div>
    </div>
    <div>
        <label class="label">Alamat</label>
        <textarea class="input" name="alamat" rows="2">{{ old('alamat', $petani->alamat) }}</textarea>
    </div>

    @if (auth()->user()->role === 'owner')
        <div>
            <label class="label">Batas bon maksimal (Rp)</label>
            <input class="input" type="number" min="0" name="batas_bon" value="{{ old('batas_bon', $petani->batas_bon) }}">
            <p class="text-xs text-slate-500 mt-1">Hanya pemilik yang bisa mengatur batas bon.</p>
        </div>
    @endif

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $petani->aktif))> Aktif
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a href="{{ route('petani.index') }}" class="btn-ghost">Batal</a>
    </div>
</form>
@endsection
