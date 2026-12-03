@extends('layouts.app')
@section('title', 'Ubah Kategori Sortasi')

@section('content')
<form method="POST" action="{{ route('kategori.update', $kategori) }}" class="card p-5 max-w-lg space-y-4">
    @csrf @method('PUT')
    <div><label class="label">Nama</label><input class="input" name="nama" required value="{{ old('nama', $kategori->nama) }}"></div>
    <div><label class="label">Potongan (%)</label><input class="input" type="number" step="0.01" min="0" max="100" name="persen" required value="{{ old('persen', $kategori->persen) }}"></div>
    <div><label class="label">Keterangan</label><input class="input" name="keterangan" value="{{ old('keterangan', $kategori->keterangan) }}"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $kategori->aktif))> Aktif</label>
    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a class="btn-ghost" href="{{ route('kategori.index') }}">Batal</a>
    </div>
</form>
@endsection
