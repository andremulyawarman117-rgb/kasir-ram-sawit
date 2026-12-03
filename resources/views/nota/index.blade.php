@extends('layouts.app')
@section('title', 'Daftar Nota')

@section('content')
<form method="GET" class="flex flex-wrap gap-2 items-end mb-4">
    <div><label class="label">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="input"></div>
    <div>
        <label class="label">Status</label>
        <select name="status" class="input">
            <option value="">Semua</option>
            <option value="sah" @selected($status === 'sah')>Sah</option>
            <option value="batal" @selected($status === 'batal')>Batal</option>
        </select>
    </div>
    <div><label class="label">No. nota</label><input name="q" value="{{ $q }}" class="input w-36" placeholder="NT-0000"></div>
    <button class="btn-ghost">Tampilkan</button>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Nota</th><th class="th">Tanggal</th><th class="th">Petani</th><th class="th text-right">Netto bayar</th><th class="th text-right">Total dibayar</th><th class="th">Metode</th><th class="th">Status</th></tr></thead>
        <tbody>
        @forelse ($data as $n)
            <tr>
                <td class="td"><a class="text-emerald-700 font-medium hover:underline" href="{{ route('nota.show', $n) }}">{{ $n->nomor_nota }}</a></td>
                <td class="td">@tgl($n->tanggal)</td>
                <td class="td">{{ $n->tiket->petani->nama }}</td>
                <td class="td text-right">@kg($n->netto_bayar)</td>
                <td class="td text-right font-semibold">@rp($n->total_dibayar)</td>
                <td class="td capitalize">{{ $n->metode }}</td>
                <td class="td"><span class="badge {{ $n->status === 'sah' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $n->status }}</span></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="7">Tidak ada nota.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>
@endsection
