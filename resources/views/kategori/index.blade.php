@extends('layouts.app')
@section('title', 'Kategori Sortasi')

@section('content')
<p class="text-sm text-slate-600 mb-4">Kategori dan besaran potongan dibakukan di sini. Saat sortasi, petugas tinggal mencentang kategori, jadi potongan sama untuk semua transaksi dan bisa dihitung ulang. <b>Angka bawaan hanya contoh</b>, sesuaikan dengan kebijakan ram.</p>

<form method="POST" action="{{ route('kategori.store') }}" class="card p-4 mb-5 grid md:grid-cols-4 gap-3 items-end">
    @csrf
    <div class="md:col-span-1"><label class="label">Nama kategori</label><input class="input" name="nama" required value="{{ old('nama') }}"></div>
    <div><label class="label">Potongan (%)</label><input class="input" type="number" step="0.01" min="0" max="100" name="persen" required value="{{ old('persen') }}"></div>
    <div><label class="label">Keterangan</label><input class="input" name="keterangan" value="{{ old('keterangan') }}"></div>
    <button class="btn-primary">+ Tambah</button>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Kategori</th><th class="th text-right">Potongan</th><th class="th">Keterangan</th><th class="th">Status</th><th class="th"></th></tr></thead>
        <tbody>
        @foreach ($data as $k)
            <tr>
                <td class="td font-medium">{{ $k->nama }}</td>
                <td class="td text-right">{{ \App\Support\Fmt::num($k->persen, 2) }}%</td>
                <td class="td">{{ $k->keterangan ?: '-' }}</td>
                <td class="td"><span class="badge {{ $k->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td text-right"><a class="text-emerald-700 hover:underline" href="{{ route('kategori.edit', $k) }}">Ubah</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
