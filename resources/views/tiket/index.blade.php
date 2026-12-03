@extends('layouts.app')
@section('title', 'Tiket Timbang')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-4">
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <div><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ $tgl }}" class="input"></div>
        <div>
            <label class="label">Status</label>
            <select name="status" class="input">
                <option value="">Semua</option>
                @foreach (\App\Models\TiketTimbang::STATUS as $k => $l)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-ghost">Tampilkan</button>
    </form>
    @if (in_array(auth()->user()->role, ['owner', 'kasir']))
        <a href="{{ route('tiket.create') }}" class="btn-primary">+ Tiket timbang baru</a>
    @endif
</div>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Tiket</th><th class="th">Petani</th><th class="th">Plat</th><th class="th text-right">Bruto</th><th class="th text-right">Tara</th><th class="th text-right">Netto</th><th class="th">Status</th></tr></thead>
        <tbody>
        @forelse ($data as $t)
            <tr>
                <td class="td"><a class="text-emerald-700 font-medium hover:underline" href="{{ route('tiket.show', $t) }}">{{ $t->nomor }}</a></td>
                <td class="td">{{ $t->petani->nama }}</td>
                <td class="td font-mono text-xs">{{ $t->kendaraan?->plat ?: '-' }}</td>
                <td class="td text-right">@kg($t->bruto)</td>
                <td class="td text-right">{{ $t->tara ? \App\Support\Fmt::kg($t->tara) : '-' }}</td>
                <td class="td text-right font-semibold">{{ $t->netto ? \App\Support\Fmt::kg($t->netto) : '-' }}</td>
                <td class="td"><span class="badge {{ \App\Models\TiketTimbang::WARNA[$t->status] }}">{{ $t->status_label }}</span></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="7">Tidak ada tiket.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>
@endsection
