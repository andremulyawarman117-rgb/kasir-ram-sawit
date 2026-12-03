@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Pengguna' : 'Pengguna Baru')

@section('content')
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card p-5 max-w-lg space-y-4">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div><label class="label">Nama</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <div>
        <label class="label">Password {{ $user->exists ? '(kosongkan kalau tidak diganti)' : '' }}</label>
        <input class="input" type="password" name="password" minlength="8" {{ $user->exists ? '' : 'required' }}>
    </div>
    <div>
        <label class="label">Peran</label>
        <select class="input" name="role" @disabled($user->exists && $user->id === auth()->id())>
            @foreach (\App\Models\User::ROLES as $k => $l)
                <option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $l }}</option>
            @endforeach
        </select>
        @if ($user->exists && $user->id === auth()->id())
            <p class="text-xs text-slate-500 mt-1">Peran akun sendiri tidak bisa diubah.</p>
            <input type="hidden" name="role" value="{{ $user->role }}">
        @endif
    </div>
    @if ($user->exists && $user->id !== auth()->id())
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Akun aktif</label>
    @endif

    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a class="btn-ghost" href="{{ route('users.index') }}">Batal</a>
    </div>
</form>
@endsection
