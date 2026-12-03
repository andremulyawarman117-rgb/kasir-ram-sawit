<?php

namespace App\Models;

use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    use PerRam;

    protected $table = 'audit_log';
    protected $guarded = [];

    /** Kejadian level platform (admin) tidak punya ram, jadi ram_id boleh kosong. */
    protected static function ramWajib(): bool
    {
        return false;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Catat kejadian non-model, misalnya login / logout. */
    public static function catat(string $aksi, ?string $keterangan = null): void
    {
        static::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'perubahan' => $keterangan,
            'ip' => request()?->ip(),
        ]);
    }
}
