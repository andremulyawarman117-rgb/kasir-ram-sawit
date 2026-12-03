<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class TiketTimbang extends Model
{
    use Auditable, PerRam;

    protected $table = 'tiket_timbang';
    protected $guarded = [];
    protected $casts = ['tara_at' => 'datetime'];

    public const STATUS = [
        'menunggu_tara' => 'Menunggu tara',
        'menunggu_sortasi' => 'Menunggu sortasi',
        'menunggu_bayar' => 'Menunggu bayar',
        'lunas' => 'Lunas',
        'batal' => 'Batal',
    ];

    public const WARNA = [
        'menunggu_tara' => 'bg-amber-100 text-amber-800',
        'menunggu_sortasi' => 'bg-sky-100 text-sky-800',
        'menunggu_bayar' => 'bg-violet-100 text-violet-800',
        'lunas' => 'bg-emerald-100 text-emerald-800',
        'batal' => 'bg-slate-200 text-slate-600',
    ];

    public function petani()
    {
        return $this->belongsTo(Petani::class);
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function sortasi()
    {
        return $this->hasOne(Sortasi::class);
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }

    /** Nota yang masih sah (tiket batal-bayar bisa punya nota lama berstatus batal). */
    public function notaSah()
    {
        return $this->hasOne(Pembayaran::class)->where('status', 'sah');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public static function buatNomor(string $tanggal): string
    {
        $urut = static::where('tanggal', $tanggal)->count() + 1;
        return 'TKT-' . str_replace('-', '', $tanggal) . '-' . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
