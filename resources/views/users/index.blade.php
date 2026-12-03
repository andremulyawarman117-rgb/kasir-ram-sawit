@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<div class="mb-4"><a href="{{ route('users.create') }}" class="btn-primary">+ Pengguna baru</a></div>

<div class="card overflow-x-auto mb-4">
    <table class="min-w-full">
        <thead><tr><th class="th">Nama</th><th class="th">Email</th><th class="th">Peran</th><th class="th">Status</th><th class="th"></th></tr></thead>
        <tbody>
        @foreach ($data as $x)
            <tr>
                <td class="td font-medium">{{ $x->name }}</td>
                <td class="td">{{ $x->email }}</td>
                <td class="td">{{ $x->role_label }}</td>
                <td class="td"><span class="badge {{ $x->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td text-right"><a class="text-emerald-700 hover:underline" href="{{ route('users.edit', $x) }}">Ubah</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card p-4 text-sm text-slate-600 max-w-2xl">
    <div class="font-semibold mb-1">Catatan pemisahan tugas</div>
    Satu akun hanya punya satu peran. Untuk ram kecil yang pegawainya merangkap, buatkan akun terpisah untuk tiap peran,
    lalu kontrol kompensasinya: log audit, review harian pemilik, dan audit sampel mingguan (menu Pemeriksaan).
</div>
@endsection
