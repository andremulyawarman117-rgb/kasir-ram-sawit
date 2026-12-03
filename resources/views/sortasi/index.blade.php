@extends('layouts.app')
@section('title', 'Sortasi')

@section('content')
<h2 class="font-semibold mb-2">Antrean sortasi</h2>
<div class="card overflow-x-auto mb-6">
    <table class="min-w-full">
        <thead><tr><th class="th">Tiket</th><th class="th">Petani</th><th class="th text-right">Netto</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($antrian as $t)
            <tr>
                <td class="td">{{ $t->nomor }}</td>
                <td class="td">{{ $t->petani->nama }}</td>
                <td class="td text-right">@kg($t->netto)</td>
                <td class="td text-right"><a class="btn-primary !py-1" href="{{ route('sortasi.form', $t) }}">Nilai mutu</a></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="4">Tidak ada tiket yang menunggu sortasi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2 class="font-semibold mb-2">Sudah disortasi, menunggu kasir</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Tiket</th><th class="th">Petani</th><th class="th text-right">Potongan</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($siap as $t)
            <tr>
                <td class="td">{{ $t->nomor }}</td>
                <td class="td">{{ $t->petani->nama }}</td>
                <td class="td text-right">{{ \App\Support\Fmt::num($t->sortasi?->total_persen ?? 0, 2) }}%</td>
                <td class="td text-right"><a class="text-emerald-700 hover:underline" href="{{ route('sortasi.form', $t) }}">Ubah</a></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="4">Kosong.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
