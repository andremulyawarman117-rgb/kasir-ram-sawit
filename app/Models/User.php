<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, Auditable;

    /** Peran di dalam sebuah ram (yang boleh dibuat pemilik ram). */
    public const ROLES = [
        'owner' => 'Pemilik',
        'kasir' => 'Kasir',
    ];

    /** Admin platform: mengelola daftar ram, tidak terikat ke ram manapun, tidak melihat data transaksi. */
    public const SUPERADMIN = 'superadmin';

    protected $fillable = ['ram_id', 'name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function ram()
    {
        return $this->belongsTo(Ram::class);
    }

    /** Pengguna milik ram aktif saja. User sengaja tidak pakai global scope (dipakai Auth untuk login). */
    public function scopeDalamRam($q)
    {
        return $q->where('ram_id', \App\Support\RamAktif::id() ?? 0);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::SUPERADMIN;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? ($this->isSuperadmin() ? 'Admin Platform' : $this->role);
    }
}
