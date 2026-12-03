<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class HargaHarian extends Model
{
    use Auditable, PerRam;

    protected $table = 'harga_harian';
    protected $guarded = [];
    protected $casts = ['terkunci' => 'boolean', 'dikunci_at' => 'datetime'];

    public function penetap()
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    /** Harga yang sudah dikunci untuk tanggal tertentu (null kalau belum ada / belum dikunci). */
    public static function terkunciUntuk(string $tanggal): ?self
    {
        return static::where('tanggal', $tanggal)->where('terkunci', true)->first();
    }
}
