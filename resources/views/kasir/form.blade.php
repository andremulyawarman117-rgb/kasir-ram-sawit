@extends('layouts.app')
@section('title', 'Bayar ' . $tiket->nomor)

@section('content')
@if (!$harga)
    <div class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        Harga untuk tanggal tiket ini belum dikunci pemilik, jadi pembayaran belum bisa diproses.
    </div>
@else
<form method="POST" action="{{ route('kasir.store', $tiket) }}" class="grid lg:grid-cols-5 gap-5"
      x-data="{
          netto: {{ (int) $tiket->netto }},
          persen: {{ (float) $persen }},
          harga: {{ (int) $harga->harga_per_kg }},
          saldo: {{ (int) $saldoBon }},
          bon: {{ (int) old('potongan_bon', 0) }},
          lain: {{ (int) old('potongan_lain', 0) }},
          metode: '{{ old('metode', 'tunai') }}',
          rp(n) { return (n < 0 ? '-' : '') + 'Rp ' + Math.abs(n).toLocaleString('id-ID') },
          get potKg() { return Math.floor((this.netto * Math.round(this.persen * 100) + 5000) / 10000) },
          get nettoBayar() { return this.netto - this.potKg },
          get nilai() { return this.nettoBayar * this.harga },
          get total() { return this.nilai - (Number(this.bon) || 0) - (Number(this.lain) || 0) }
      }">
    @csrf

    {{-- Input kasir --}}
    <div class="card p-5 lg:col-span-2 space-y-4 self-start">
        <div class="text-sm">
            <div class="font-semibold">{{ $tiket->petani->nama }}</div>
            <div class="text-slate-500">{{ $tiket->kendaraan?->plat ?: 'tanpa plat' }} · {{ $tiket->nomor }}</div>
        </div>

        <div>
            <label class="label">Potong bon (Rp) <span class="font-normal text-slate-500">· saldo bon @rp($saldoBon)</span></label>
            <input class="input" type="number" min="0" :max="Math.min(saldo, nilai)" name="potongan_bon" x-model.number="bon">
        </div>
        <div>
            <label class="label">Potongan lain (Rp)</label>
            <input class="input" type="number" min="0" name="potongan_lain" x-model.number="lain">
        </div>
        <div x-show="lain > 0">
            <label class="label">Keterangan potongan lain</label>
            <input class="input" name="ket_potongan_lain" value="{{ old('ket_potongan_lain') }}" placeholder="Ongkos angkut / pupuk / dll.">
        </div>

        <div>
            <label class="label">Metode bayar</label>
            <select class="input" name="metode" x-model="metode">
                <option value="tunai">Tunai</option>
                <option value="transfer">Transfer</option>
            </select>
        </div>
        <div x-show="metode === 'transfer'">
            <label class="label">No. referensi / bukti transfer</label>
            <input class="input" name="bukti_transfer" value="{{ old('bukti_transfer') }}">
        </div>

        <button class="btn-primary w-full" :disabled="total < 0" @click="if (!confirm('Total dibayar ' + rp(total) + '. Lanjut buat nota?')) $event.preventDefault()">Bayar &amp; terbitkan nota</button>
        <p class="text-xs text-slate-500">Angka di kanan hanya preview. Hitungan resmi dilakukan server saat disimpan.</p>
    </div>

    {{-- Rincian hitungan (Tabel 5 laporan) --}}
    <div class="card p-5 lg:col-span-3">
        <div class="font-semibold mb-3">Rincian perhitungan</div>
        <table class="w-full text-sm">
            <tr><td class="py-1.5 text-slate-500">Netto</td><td class="py-1.5 text-right" x-text="netto.toLocaleString('id-ID') + ' kg'"></td></tr>
            <tr><td class="py-1.5 text-slate-500">Potongan sortasi <span x-text="persen.toString().replace('.', ',')"></span>%
                @foreach ($tiket->sortasi?->items ?? [] as $i)
                    <span class="badge bg-slate-100">{{ $i->nama }}</span>
                @endforeach
            </td><td class="py-1.5 text-right" x-text="'− ' + potKg.toLocaleString('id-ID') + ' kg'"></td></tr>
            <tr class="border-t"><td class="py-1.5 text-slate-500">Netto bayar</td><td class="py-1.5 text-right font-medium" x-text="nettoBayar.toLocaleString('id-ID') + ' kg'"></td></tr>
            <tr><td class="py-1.5 text-slate-500">Harga per kg</td><td class="py-1.5 text-right" x-text="rp(harga)"></td></tr>
            <tr class="border-t"><td class="py-1.5 font-medium">Nilai pembelian</td><td class="py-1.5 text-right font-medium" x-text="rp(nilai)"></td></tr>
            <tr><td class="py-1.5 text-slate-500">Potongan bon</td><td class="py-1.5 text-right" x-text="'− ' + rp(Number(bon) || 0)"></td></tr>
            <tr><td class="py-1.5 text-slate-500">Potongan lain</td><td class="py-1.5 text-right" x-text="'− ' + rp(Number(lain) || 0)"></td></tr>
            <tr class="border-t-2 border-slate-300"><td class="py-2 text-base font-bold">Total dibayar</td>
                <td class="py-2 text-right text-2xl font-bold" :class="total < 0 ? 'text-rose-600' : 'text-emerald-700'" x-text="rp(total)"></td></tr>
        </table>
        <div class="text-xs text-rose-600 mt-2" x-show="total < 0">Total negatif, kurangi potongan.</div>
        <div class="text-xs text-rose-600 mt-1" x-show="bon > saldo">Potongan bon melebihi saldo bon.</div>
    </div>
</form>
@endif
@endsection
