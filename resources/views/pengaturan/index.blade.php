@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
<form method="POST" action="{{ route('pengaturan.update') }}" class="card p-5 max-w-lg space-y-4">
    @csrf @method('PUT')

    <div>
        <label class="label">Toleransi selisih kas (Rp)</label>
        <input class="input" type="number" min="0" name="toleransi_selisih" value="{{ old('toleransi_selisih', $nilai['toleransi_selisih']) }}" required>
        <p class="text-xs text-slate-500 mt-1">Selisih di atas ini wajib diberi catatan saat tutup kasir.</p>
    </div>
    <div>
        <label class="label">Batas uang tunai di laci (Rp)</label>
        <input class="input" type="number" min="0" name="batas_kas_laci" value="{{ old('batas_kas_laci', $nilai['batas_kas_laci']) }}" required>
        <p class="text-xs text-slate-500 mt-1">Di atas ini, kasir disarankan setor kelebihan ke pemilik.</p>
    </div>
    <div>
        <label class="label">Batas bon awal petani baru (Rp)</label>
        <input class="input" type="number" min="0" name="batas_bon_default" value="{{ old('batas_bon_default', $nilai['batas_bon_default']) }}" required>
    </div>
    <div>
        <label class="label">Jatuh tempo bon (hari)</label>
        <input class="input" type="number" min="1" max="365" name="tempo_bon_hari" value="{{ old('tempo_bon_hari', $nilai['tempo_bon_hari']) }}" required>
    </div>

    <button class="btn-primary">Simpan</button>
</form>
@endsection
