<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Pasang di model supaya setiap tambah/ubah/hapus tercatat di tabel audit_log
 * (siapa mengubah apa dan kapan).
 */
trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(fn ($m) => static::catatAudit($m, 'tambah', $m->getAttributes()));

        static::updated(function ($m) {
            $diff = [];
            foreach ($m->getChanges() as $k => $baru) {
                if ($k === 'updated_at') continue;
                $diff[$k] = ['dari' => $m->getOriginal($k), 'ke' => $baru];
            }
            if ($diff) static::catatAudit($m, 'ubah', $diff);
        });

        static::deleted(fn ($m) => static::catatAudit($m, 'hapus', $m->getOriginal()));
    }

    protected static function catatAudit($m, string $aksi, array $data): void
    {
        unset($data['password'], $data['remember_token']);
        if (isset($data['password'])) $data['password'] = '***';

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'model' => class_basename($m),
            'model_id' => $m->getKey(),
            'perubahan' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'ip' => request()?->ip(),
        ]);
    }
}
