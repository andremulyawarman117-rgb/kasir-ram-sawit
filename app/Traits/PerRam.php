<?php

namespace App\Traits;

use App\Models\Ram;
use App\Scopes\RamScope;
use App\Support\RamAktif;
use RuntimeException;

/**
 * Pasang di model yang datanya milik satu ram.
 *  - Semua query otomatis dibatasi ke ram aktif (RamScope), termasuk route model binding,
 *    relasi, whereHas, update/delete massal.
 *  - Saat membuat data baru, ram_id diisi otomatis dari ram aktif.
 *  - ram_id tidak bisa dipindah ke ram lain setelah dibuat.
 *
 * Mau sengaja lintas ram (hanya admin platform): Model::withoutGlobalScopes() atau withoutGlobalScope(RamScope::class).
 */
trait PerRam
{
    protected static function bootPerRam(): void
    {
        static::addGlobalScope(new RamScope());

        static::creating(function ($m) {
            if ($m->ram_id === null) {
                $id = RamAktif::id();
                if ($id === null && static::ramWajib()) {
                    throw new RuntimeException('Tidak ada ram aktif: data ' . class_basename($m) . ' tidak bisa dibuat.');
                }
                $m->ram_id = $id;
            }
        });

        static::updating(function ($m) {
            if ($m->isDirty('ram_id') && $m->getOriginal('ram_id') !== null) {
                throw new RuntimeException('Data tidak boleh dipindahkan ke ram lain.');
            }
        });
    }

    /** Model yang boleh punya ram_id null menimpa method ini (contoh: AuditLog). */
    protected static function ramWajib(): bool
    {
        return true;
    }

    public function ram()
    {
        return $this->belongsTo(Ram::class);
    }
}
