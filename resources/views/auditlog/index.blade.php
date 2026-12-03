@extends('layouts.app')
@section('title', 'Log Audit')

@section('content')
<form method="GET" class="flex flex-wrap gap-2 items-end mb-4">
    <div>
        <label class="label">Data</label>
        <select name="model" class="input">
            <option value="">Semua</option>
            @foreach ($modelList as $m) <option value="{{ $m }}" @selected($model === $m)>{{ $m }}</option> @endforeach
        </select>
    </div>
    <div>
        <label class="label">Pengguna</label>
        <select name="user_id" class="input">
            <option value="">Semua</option>
            @foreach ($users as $x) <option value="{{ $x->id }}" @selected((string) $user === (string) $x->id)>{{ $x->name }}</option> @endforeach
        </select>
    </div>
    <button class="btn-ghost">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full">
        <thead><tr><th class="th">Waktu</th><th class="th">Siapa</th><th class="th">Aksi</th><th class="th">Data</th><th class="th">Perubahan</th></tr></thead>
        <tbody>
        @forelse ($data as $l)
            <tr>
                <td class="td whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                <td class="td">{{ $l->user?->name ?: '-' }}<div class="text-[11px] text-slate-400">{{ $l->ip }}</div></td>
                <td class="td">{{ $l->aksi }}</td>
                <td class="td">{{ $l->model ? $l->model . ' #' . $l->model_id : '-' }}</td>
                <td class="td max-w-md"><div class="text-xs text-slate-600 break-words">{{ \Illuminate\Support\Str::limit((string) $l->perubahan, 300) }}</div></td>
            </tr>
        @empty
            <tr><td class="td text-center text-slate-500" colspan="5">Belum ada log.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>
@endsection
