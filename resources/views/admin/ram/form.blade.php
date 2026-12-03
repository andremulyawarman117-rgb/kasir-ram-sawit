@extends('layouts.app')
@section('title', $ram->exists ? 'Ubah Ram' : 'Ram Baru')

@section('content')
<form method="POST" action="{{ $ram->exists ? route('admin.ram.update', $ram) : route('admin.ram.store') }}" class="card p-5 max-w-xl space-y-4">
    @csrf
    @if ($ram->exists) @method('PUT') @endif

    <div><label class="label">Nama ram</label><input class="input" name="nama" value="{{ old('nama', $ram->nama) }}" required placeholder="Contoh: Ram Sawit Makmur"></div>
    <div><label class="label">Alamat (tercetak di nota)</label><textarea class="input" name="alamat" rows="2">{{ old('alamat', $ram->alamat) }}</textarea></div>
    <div><label class="label">Telepon (tercetak di nota)</label><input class="input" name="telepon" value="{{ old('telepon', $ram->telepon) }}"></div>
    <div>
        <label class="label">Zona waktu</label>
        <select class="input" name="zona_waktu">
            @foreach (\App\Models\Ram::ZONA as $k => $l)
                <option value="{{ $k }}" @selected(old('zona_waktu', $ram->zona_waktu) === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-500">Menentukan pergantian "hari ini" (harga harian, nomor tiket, tutup kasir) untuk ram ini.</p>
    </div>

    @unless ($ram->exists)
        <div class="border-t border-slate-200 pt-4">
            <div class="mb-3 text-sm font-semibold text-slate-700">Akun pemilik ram</div>
            <div class="space-y-4">
                <div><label class="label">Nama pemilik</label><input class="input" name="owner_nama" value="{{ old('owner_nama') }}" required></div>
                <div><label class="label">Email pemilik (untuk login)</label><input class="input" type="email" name="owner_email" value="{{ old('owner_email') }}" required autocomplete="off"></div>
                <div><label class="label">Password awal</label><input class="input" type="password" name="owner_password" minlength="8" required autocomplete="new-password"><p class="mt-1 text-xs text-slate-500">Minimal 8 karakter. Minta pemilik menggantinya setelah masuk (menu di kiri bawah, ketuk namanya).</p></div>
            </div>
        </div>
    @else
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $ram->aktif))> Ram aktif <span class="text-slate-500">(hilangkan centang untuk menangguhkan: semua pengguna ram ini tidak bisa masuk)</span></label>
    @endunless

    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a class="btn-ghost" href="{{ $ram->exists ? route('admin.ram.show', $ram) : route('admin.ram.index') }}">Batal</a>
    </div>
</form>
@endsection
