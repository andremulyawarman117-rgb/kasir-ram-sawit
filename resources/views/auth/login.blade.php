<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Kasir Ram Sawit</title>
    @include('partials.head')
</head>
<body class="bg-paper font-sans text-slate-800 antialiased">
@php
    // Hanya tampil kalau APP_DEMO=true (lokal). Di server sungguhan panel ini tidak muncul.
    $akun = [
        ['Admin platform', 'admin@platform.test'],
        ['Pemilik Makmur', 'owner@ram.test'], ['Kasir Makmur', 'kasir@ram.test'],
        ['Pemilik Sentosa', 'owner2@ram.test'], ['Kasir Sentosa', 'kasir2@ram.test'],
    ];
    $baris = [1, 2, 3, 4, 3, 2, 1];
@endphp
<div class="min-h-screen lg:grid lg:grid-cols-[1.05fr_1fr]" x-data="{ email: @js(old('email', '')), pass: '' }">

    {{-- Panel merek --}}
    <section class="relative hidden overflow-hidden bg-emerald-900 text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
        <svg class="pointer-events-none absolute -bottom-24 -right-24 h-[34rem] w-[34rem] text-sawit-500 opacity-[.13]" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
            @foreach ($baris as $i => $n)
                @for ($j = 0; $j < $n; $j++)
                    <circle cx="{{ 100 + ($j - ($n - 1) / 2) * 34 }}" cy="{{ 20 + $i * 30 }}" r="15"/>
                @endfor
            @endforeach
        </svg>

        <div class="relative flex items-center gap-3">
            @include('partials.logo', ['class' => 'h-12 w-12'])
            <div class="font-display text-2xl font-bold tracking-tight">Ram Sawit</div>
        </div>

        <div class="relative max-w-md">
            <h1 class="font-display text-5xl font-bold leading-[1.05] tracking-tight">Dari timbangan sampai nota, semua tercatat.</h1>
            <p class="mt-5 text-base leading-relaxed text-emerald-100/80">Catat tiket timbang, sortasi, pembayaran, dan tutup kasir dalam satu alur. Setiap perubahan tersimpan di log audit.</p>
            <ol class="mt-8 flex flex-wrap items-center gap-2 text-sm font-semibold">
                @foreach (['Timbang', 'Sortasi', 'Bayar', 'Tutup kasir'] as $i => $tahap)
                    <li class="rounded-full bg-white/10 px-3.5 py-1.5">{{ $tahap }}</li>
                    @if (!$loop->last)<li aria-hidden="true" class="text-sawit-400">&rarr;</li>@endif
                @endforeach
            </ol>
        </div>

        <div class="relative text-sm text-emerald-300">Kasir pembelian tandan buah segar (TBS)</div>
    </section>

    {{-- Form masuk --}}
    <section class="flex min-h-screen items-center justify-center p-5 lg:min-h-0 lg:p-12">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                @include('partials.logo', ['class' => 'h-11 w-11'])
                <div>
                    <div class="font-display text-xl font-bold leading-none tracking-tight text-slate-900">Ram Sawit</div>
                    <div class="mt-1 text-xs text-slate-500">Kasir pembelian TBS</div>
                </div>
            </div>

            <h2 class="font-display text-3xl font-bold tracking-tight text-slate-900">Masuk</h2>
            <p class="mb-6 mt-1 text-sm text-slate-500">Gunakan akun dari pemilik ram kamu.</p>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-900" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" type="email" name="email" x-model="email" required autofocus autocomplete="username" class="input">
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input id="password" type="password" name="password" x-model="pass" required autocomplete="current-password" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500"> Ingat saya
                </label>
                <button class="btn-primary w-full !py-3">Masuk</button>
            </form>

            @if (config('app.demo'))
                <div class="mt-8 rounded-2xl border border-emerald-900/10 bg-white p-4">
                    <div class="text-sm font-semibold text-slate-700">Akun demo</div>
                    <p class="mb-3 mt-0.5 text-xs text-slate-500">Ada 2 ram contoh dengan data terpisah. Pilih akun untuk mengisi form. Password semuanya <code class="rounded bg-slate-100 px-1">password</code>.</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($akun as [$nama, $surel])
                            <button type="button" @click="email = '{{ $surel }}'; pass = 'password'"
                                    class="rounded-full border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-700 transition hover:border-emerald-500 hover:bg-emerald-50 hover:text-emerald-800">{{ $nama }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
</body>
</html>
