<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu ram = satu tenant. Model ini sengaja TIDAK memakai RamScope
 * (hanya admin platform yang mengelolanya).
 */
class Ram extends Model
{
    use Auditable;

    protected $table = 'ram';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean'];

    public const ZONA = [
        'Asia/Jakarta' => 'WIB (Sumatera, Jawa, Kalimantan Barat/Tengah)',
        'Asia/Makassar' => 'WITA (Kalimantan Timur/Selatan/Utara, Sulawesi, Bali, NTB, NTT)',
        'Asia/Jayapura' => 'WIT (Maluku, Papua)',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public static function buatKode(): string
    {
        $maks = static::pluck('kode')->map(fn ($k) => (int) substr($k, 4))->max() ?? 0;

        return 'RAM-' . str_pad((string) ($maks + 1), 3, '0', STR_PAD_LEFT);
    }

    public function getZonaLabelAttribute(): string
    {
        return self::ZONA[$this->zona_waktu] ?? $this->zona_waktu;
    }
}
