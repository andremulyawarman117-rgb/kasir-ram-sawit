@extends('layouts.app')
@section('title', 'Kendaraan')

@section('content')
<form method="POST" action="{{ route('kendaraan.store') }}" class="card p-4 mb-5 grid md:grid-cols-4 gap-3 items-end">
    @csrf
    <div><label class="label">Plat nomor</label><input class="input uppercase" name="plat" value="{{ old('plat') }}" required></div>
    <div><label class="label">Jenis</label><input class="input" name="jenis" value="{{ old('jenis') }}" placeholder="Pick up / truk"></div>
    <div>
        <label class="label">Pemilik</label>
        <select class="input" name="petani_id">
            <option value="">- tidak terikat -</option>
            @foreach ($petani as $p)
                <option value="{{ $p->id }}" @selected(old('petani_id') == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn-primary">+ Tambah</button>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Plat</th><th class="th">Jenis</th><th class="th">Pemilik</th><th class="th"></th></tr></thead>
        <tbody>
        @forelse ($data as $k)
            <tr>
                <td class="td font-mono">{{ $k->plat }}</td>
                <td class="td">{{ $k->jenis ?: '-' }}</td>
                <td class="td">{{ $k->petani?->nama ?: '-' }}</td>
                <td class="td text-right">
                    @if (in_array(auth()->user()->role, ['owner', 'kasir']))
                        <form method="POST" action="{{ route('kendaraan.destroy', $k) }}" onsubmit="return confirm('Hapus kendaraan ini?')">
                            @csrf @method('DELETE')
                            <button class="text-rose-600 hover:underline text-sm">Hapus</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="4">Belum ada kendaraan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>
@endsection
