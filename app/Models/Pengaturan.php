<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use Auditable, PerRam;

    protected $table = 'pengaturan';
    protected $guarded = [];

    public const DEFAULT = [
        'toleransi_selisih' => 0,       // selisih kas yang masih ditoleransi (Rp)
        'batas_kas_laci' => 5000000,    // di atas ini kasir disarankan setor ke pemilik (Rp)
        'batas_bon_default' => 1000000, // batas bon awal untuk petani baru (Rp)
        'tempo_bon_hari' => 30,         // jatuh tempo bon (hari)
    ];

    public static function ambil(string $kunci): int
    {
        $row = static::where('kunci', $kunci)->first();
        return (int) ($row?->nilai ?? self::DEFAULT[$kunci] ?? 0);
    }

    public static function simpan(string $kunci, int $nilai): void
    {
        static::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
    }
}
