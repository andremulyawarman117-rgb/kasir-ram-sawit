<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $nota->nomor_nota }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        body { font-family: 'Courier New', monospace; font-size: 12px; width: 72mm; margin: 0 auto; color: #000; }
        h1 { font-size: 14px; text-align: center; margin: 0; }
        .c { text-align: center; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        .b { font-weight: bold; }
        .batal { text-align: center; font-weight: bold; border: 2px solid #000; padding: 2px; margin: 4px 0; }
        @media print { .no-print { display: none; } }
        .no-print button { font-size: 16px; padding: 8px 18px; }
    </style>
</head>
<body onload="window.print()">
    <div class="c"><svg width="38" height="38" viewBox="0 0 64 64" aria-hidden="true"><g fill="#000"><path d="M32 25C29.6 17 29.6 11.5 32 6C34.4 11.5 34.4 17 32 25Z"/><path d="M32 25C29.6 17 29.6 11.5 32 6C34.4 11.5 34.4 17 32 25Z" transform="rotate(-52 32 25)"/><path d="M32 25C29.6 17 29.6 11.5 32 6C34.4 11.5 34.4 17 32 25Z" transform="rotate(52 32 25)"/><circle cx="32" cy="29" r="4.5"/><circle cx="27.5" cy="36.8" r="4.5"/><circle cx="36.5" cy="36.8" r="4.5"/><circle cx="23" cy="44.6" r="4.5"/><circle cx="32" cy="44.6" r="4.5"/><circle cx="41" cy="44.6" r="4.5"/><circle cx="27.5" cy="52.4" r="4.5"/><circle cx="36.5" cy="52.4" r="4.5"/></g></svg></div>
    <h1>{{ strtoupper($nota->ram->nama) }}</h1>
    @if ($nota->ram->alamat)<div class="c">{{ $nota->ram->alamat }}</div>@endif
    @if ($nota->ram->telepon)<div class="c">Telp. {{ $nota->ram->telepon }}</div>@endif
    <div class="c">Nota Pembelian TBS</div>
    <hr>
    @if ($nota->status !== 'sah') <div class="batal">NOTA DIBATALKAN</div> @endif
    <div class="row"><span>No. Nota</span><span class="b">{{ $nota->nomor_nota }}</span></div>
    <div class="row"><span>Tiket</span><span>{{ $nota->tiket->nomor }}</span></div>
    <div class="row"><span>Waktu</span><span>{{ $nota->dibayar_at->format('d/m/Y H:i') }}</span></div>
    <div class="row"><span>Petani</span><span>{{ $nota->tiket->petani->nama }}</span></div>
    <div class="row"><span>Plat</span><span>{{ $nota->tiket->kendaraan?->plat ?: '-' }}</span></div>
    <hr>
    <div class="row"><span>Bruto</span><span>@kg($nota->tiket->bruto)</span></div>
    <div class="row"><span>Tara</span><span>@kg($nota->tiket->tara)</span></div>
    <div class="row b"><span>Netto</span><span>@kg($nota->netto)</span></div>
    <div class="row"><span>Pot. sortasi {{ \App\Support\Fmt::num($nota->persen_sortasi, 2) }}%</span><span>-@kg($nota->potongan_sortasi_kg)</span></div>
    <div class="row b"><span>Netto bayar</span><span>@kg($nota->netto_bayar)</span></div>
    <div class="row"><span>Harga/kg</span><span>@rp($nota->harga_per_kg)</span></div>
    <hr>
    <div class="row b"><span>Nilai pembelian</span><span>@rp($nota->nilai_pembelian)</span></div>
    @if ($nota->potongan_bon > 0) <div class="row"><span>Potongan bon</span><span>-@rp($nota->potongan_bon)</span></div> @endif
    @if ($nota->potongan_lain > 0) <div class="row"><span>Pot. {{ $nota->ket_potongan_lain ?: 'lain' }}</span><span>-@rp($nota->potongan_lain)</span></div> @endif
    <hr>
    <div class="row b" style="font-size:14px"><span>TOTAL BAYAR</span><span>@rp($nota->total_dibayar)</span></div>
    <div class="row"><span>Metode</span><span>{{ ucfirst($nota->metode) }}</span></div>
    <hr>
    <div class="c">Kasir: {{ $nota->kasir->name }}</div>
    <div class="c">Terima kasih</div>
    <p class="no-print c"><button onclick="window.print()">Cetak</button></p>
</body>
</html>
