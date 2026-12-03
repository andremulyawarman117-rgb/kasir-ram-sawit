<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use Auditable, PerRam;

    protected $table = 'pembayaran';
    protected $guarded = [];
    protected $casts = ['dibayar_at' => 'datetime'];

    public function tiket()
    {
        return $this->belongsTo(TiketTimbang::class, 'tiket_timbang_id');
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function tutupKasir()
    {
        return $this->belongsTo(TutupKasir::class);
    }

    public function pemeriksaans()
    {
        return $this->hasMany(Pemeriksaan::class);
    }

    public static function urutBerikut(): int
    {
        return ((int) static::max('urut')) + 1;
    }

    public static function formatNomor(int $urut): string
    {
        return 'NT-' . str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
    }
}
