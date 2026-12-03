@extends('layouts.app')
@section('title', 'Petani / Pengepul')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ $q }}" placeholder="Cari nama / kode" class="input w-60">
        <button class="btn-ghost">Cari</button>
    </form>
    <a href="{{ route('petani.create') }}" class="btn-primary">+ Petani baru</a>
</div>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Kode</th><th class="th">Nama</th><th class="th">Tipe</th><th class="th">Telepon</th><th class="th text-right">Batas bon</th><th class="th">Status</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($data as $p)
            <tr>
                <td class="td font-mono text-xs">{{ $p->kode }}</td>
                <td class="td font-medium"><a class="hover:underline" href="{{ route('petani.show', $p) }}">{{ $p->nama }}</a></td>
                <td class="td capitalize">{{ $p->tipe }}</td>
                <td class="td">{{ $p->telepon ?: '-' }}</td>
                <td class="td text-right">@rp($p->batas_bon)</td>
                <td class="td"><span class="badge {{ $p->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td text-right"><a class="text-emerald-700 hover:underline" href="{{ route('petani.edit', $p) }}">Ubah</a></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="7">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>
@endsection
