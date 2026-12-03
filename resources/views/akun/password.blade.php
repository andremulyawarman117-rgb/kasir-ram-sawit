@extends('layouts.app')
@section('title', 'Ganti Password')

@section('content')
<form method="POST" action="{{ route('akun.update') }}" class="card p-5 max-w-lg space-y-4">
    @csrf @method('PUT')

    <div class="text-sm text-slate-600">Masuk sebagai <span class="font-semibold">{{ auth()->user()->name }}</span> ({{ auth()->user()->email }}).</div>
    <div><label class="label">Password lama</label><input class="input" type="password" name="password_lama" required autocomplete="current-password"></div>
    <div><label class="label">Password baru (minimal 8 karakter)</label><input class="input" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
    <div><label class="label">Ulangi password baru</label><input class="input" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></div>

    <button class="btn-primary">Simpan password</button>
</form>
@endsection
