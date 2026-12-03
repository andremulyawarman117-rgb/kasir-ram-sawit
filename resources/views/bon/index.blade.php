@extends('layouts.app')
@section('title', 'Bon Petani')

@section('content')
@php $u = auth()->user(); @endphp

@if ($u->role === 'kasir')
<form method="POST" action="{{ route('bon.store') }}" class="card p-4 mb-5 grid md:grid-cols-5 gap-3 items-end">
    @csrf
    <div class="md:col-span-2">
        <label class="label">Petani</label>
        <select name="petani_id" class="input" required>
            <option value="">- pilih -</option>
            @foreach ($petani as $p)
                <option value="{{ $p->id }}" @selected(old('petani_id') == $p->id)>{{ $p->nama }} (batas @rp($p->batas_bon))</option>
            @endforeach
        </select>
    </div>
    <div><label class="label">Jumlah (Rp)</label><input class="input" type="number" min="1" name="jumlah" value="{{ old('jumlah') }}" required></div>
    <div><label class="label">Jatuh tempo</label><input class="input" type="date" name="jatuh_tempo" value="{{ old('jatuh_tempo') }}" min="{{ now()->addDay()->toDateString() }}"><div class="text-[11px] text-slate-500">Kosong = {{ $tempo }} hari</div></div>
    <button class="btn-primary">Ajukan bon</button>
    <div class="md:col-span-5"><input class="input" name="keterangan" placeholder="Keterangan (opsional)" value="{{ old('keterangan') }}"></div>
</form>
@endif

<h2 class="font-semibold mb-2">Menunggu persetujuan pemilik</h2>
<div class="card overflow-x-auto mb-6">
    <table class="min-w-full">
        <thead><tr><th class="th">Diajukan</th><th class="th">Petani</th><th class="th text-right">Jumlah</th><th class="th">Jatuh tempo</th><th class="th">Oleh</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($menunggu as $b)
            <tr>
                <td class="td">{{ $b->created_at->format('d/m H:i') }}</td>
                <td class="td">{{ $b->petani->nama }}<div class="text-xs text-slate-500">saldo @rp($b->petani->saldoBon()) / batas @rp($b->petani->batas_bon)</div></td>
                <td class="td text-right font-semibold">@rp($b->jumlah)</td>
                <td class="td">@tgl($b->jatuh_tempo)</td>
                <td class="td">{{ $b->pengaju->name }}</td>
                <td class="td text-right">
                    @if ($u->role === 'owner')
                        <form method="POST" action="{{ route('bon.proses', $b) }}" class="inline-flex gap-1">
                            @csrf
                            <button name="aksi" value="setuju" class="btn-primary !py-1 !px-3">Setujui</button>
                            <button name="aksi" value="tolak" class="btn-ghost !py-1 !px-3">Tolak</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="6">Tidak ada pengajuan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2 class="font-semibold mb-2">Saldo bon per petani</h2>
<div class="card overflow-x-auto mb-6">
    <table class="min-w-full">
        <thead><tr><th class="th">Petani</th><th class="th text-right">Saldo bon</th><th class="th text-right">Batas</th><th class="th text-right">Macet (lewat tempo)</th></tr></thead>
        <tbody>
        @forelse ($petaniBon as $x)
            <tr>
                <td class="td"><a class="text-emerald-700 hover:underline" href="{{ route('petani.show', $x->p) }}">{{ $x->p->nama }}</a></td>
                <td class="td text-right font-semibold">@rp($x->saldo)</td>
                <td class="td text-right">@rp($x->p->batas_bon)</td>
                <td class="td text-right {{ $x->macet > 0 ? 'text-rose-600 font-semibold' : '' }}">@rp($x->macet)</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="4">Tidak ada saldo bon.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2 class="font-semibold mb-2">Riwayat pengajuan</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Diproses</th><th class="th">Petani</th><th class="th text-right">Jumlah</th><th class="th">Status</th><th class="th">Diajukan</th><th class="th">Diproses oleh</th></tr></thead>
        <tbody>
        @forelse ($riwayat as $b)
            <tr>
                <td class="td">{{ $b->diproses_at?->format('d/m H:i') }}</td>
                <td class="td">{{ $b->petani->nama }}</td>
                <td class="td text-right">@rp($b->jumlah)</td>
                <td class="td"><span class="badge {{ $b->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $b->status }}</span></td>
                <td class="td">{{ $b->pengaju->name }}</td>
                <td class="td">{{ $b->pemroses?->name }}</td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="6">Belum ada.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
