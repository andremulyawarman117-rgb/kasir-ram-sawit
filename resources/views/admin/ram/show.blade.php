@extends('layouts.app')
@section('title', $ram->nama)

@section('content')
<div class="mb-5 grid gap-4 md:grid-cols-[1.4fr_1fr]">
    <div class="card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="font-mono text-xs text-slate-500">{{ $ram->kode }}</div>
                <div class="text-lg font-semibold text-slate-900">{{ $ram->nama }}</div>
            </div>
            <span class="badge {{ $ram->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $ram->aktif ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex gap-3"><dt class="w-24 shrink-0 text-slate-500">Alamat</dt><dd>{{ $ram->alamat ?: '-' }}</dd></div>
            <div class="flex gap-3"><dt class="w-24 shrink-0 text-slate-500">Telepon</dt><dd>{{ $ram->telepon ?: '-' }}</dd></div>
            <div class="flex gap-3"><dt class="w-24 shrink-0 text-slate-500">Zona waktu</dt><dd>{{ $ram->zona_label }}</dd></div>
        </dl>
        <div class="mt-4 flex gap-2">
            <a class="btn-ghost" href="{{ route('admin.ram.edit', $ram) }}">Ubah / nonaktifkan</a>
            <a class="btn-ghost" href="{{ route('admin.ram.index') }}">Kembali</a>
        </div>
    </div>

    <div class="card grid grid-cols-3 divide-x divide-slate-100 p-5 text-center">
        <div><div class="font-display text-3xl font-bold text-slate-900">{{ $ringkas['petani'] }}</div><div class="mt-1 text-xs text-slate-500">Petani</div></div>
        <div><div class="font-display text-3xl font-bold text-slate-900">{{ $ringkas['tiket'] }}</div><div class="mt-1 text-xs text-slate-500">Tiket timbang</div></div>
        <div><div class="font-display text-3xl font-bold text-slate-900">{{ $ringkas['nota'] }}</div><div class="mt-1 text-xs text-slate-500">Nota sah</div></div>
    </div>
</div>

<h2 class="mb-2">Pengguna ram ini</h2>
<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Nama</th><th class="th">Email</th><th class="th">Peran</th><th class="th">Status</th><th class="th">Ganti password</th></tr></thead>
        <tbody>
        @foreach ($users as $x)
            <tr>
                <td class="td font-medium">{{ $x->name }}</td>
                <td class="td">{{ $x->email }}</td>
                <td class="td">{{ $x->role_label }}</td>
                <td class="td"><span class="badge {{ $x->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td">
                    <form method="POST" action="{{ route('admin.ram.password', [$ram, $x]) }}" class="flex gap-2" onsubmit="return confirm('Ganti password {{ $x->name }}?')">
                        @csrf @method('PUT')
                        <input class="input !py-1.5" type="password" name="password" minlength="8" placeholder="Password baru" required autocomplete="new-password">
                        <button class="btn-ghost !py-1.5">Ganti</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="mt-3 max-w-2xl text-xs text-slate-500">Penggantian password tercatat di log audit ram ini, jadi pemilik bisa melihatnya.</p>
@endsection
