@extends('layouts.app')
@section('title', 'Daftar Ram')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="max-w-xl text-sm text-slate-600">Tiap ram punya data sendiri dan terpisah penuh. Di sini hanya tampil angka ringkas, isi transaksi tidak bisa dilihat admin platform.</p>
    <a href="{{ route('admin.ram.create') }}" class="btn-primary">+ Ram baru</a>
</div>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead>
            <tr>
                <th class="th">Kode</th><th class="th">Nama ram</th><th class="th">Zona waktu</th>
                <th class="th text-right">Pengguna</th><th class="th text-right">Petani</th><th class="th text-right">Nota sah</th>
                <th class="th">Transaksi terakhir</th><th class="th">Status</th><th class="th"></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($data as $r)
            <tr>
                <td class="td font-mono">{{ $r->kode }}</td>
                <td class="td font-medium">{{ $r->nama }}</td>
                <td class="td">{{ str_replace('Asia/', '', $r->zona_waktu) }}</td>
                <td class="td text-right">{{ $pengguna[$r->id] ?? 0 }}</td>
                <td class="td text-right">{{ $petani[$r->id] ?? 0 }}</td>
                <td class="td text-right">{{ $nota[$r->id]->n ?? 0 }}</td>
                <td class="td">{{ isset($nota[$r->id]) ? \App\Support\Fmt::tgl($nota[$r->id]->terakhir, 'd M Y H:i') : '-' }}</td>
                <td class="td"><span class="badge {{ $r->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $r->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td text-right"><a class="text-emerald-700 hover:underline" href="{{ route('admin.ram.show', $r) }}">Kelola</a></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="9">Belum ada ram. Buat ram pertama dengan tombol di atas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
