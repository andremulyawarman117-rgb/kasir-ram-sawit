<?php

namespace App\Support;

use App\Models\Ram;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Rule;

/**
 * Sumber kebenaran tunggal: "sekarang kita bekerja untuk ram yang mana?".
 *
 * - Saat ada pengguna login, ram aktif = ram milik pengguna itu (tidak bisa diganti dari request).
 * - Admin platform (ram_id null) tidak punya ram aktif, jadi semua query data ram mengembalikan kosong.
 * - Untuk seeder / artisan / test yang butuh bekerja atas nama sebuah ram: RamAktif::sebagai($ramId, fn () => ...).
 */
class RamAktif
{
    private static bool $dipaksa = false;
    private static ?int $paksaId = null;

    public static function id(): ?int
    {
        if (self::$dipaksa) {
            return self::$paksaId;
        }

        $user = Auth::user();

        return $user?->ram_id ? (int) $user->ram_id : null;
    }

    public static function ram(): ?Ram
    {
        $id = self::id();

        return $id ? Ram::find($id) : null;
    }

    /** Jalankan blok kode seolah-olah sedang bekerja di ram tertentu (null = tanpa ram). */
    public static function sebagai(?int $ramId, Closure $fn): mixed
    {
        [$d, $i] = [self::$dipaksa, self::$paksaId];
        self::$dipaksa = true;
        self::$paksaId = $ramId;

        try {
            return $fn();
        } finally {
            [self::$dipaksa, self::$paksaId] = [$d, $i];
        }
    }

    /**
     * Aturan validasi "exists" yang hanya melihat data ram aktif.
     * (exists:tabel,kolom biasa TIDAK kena scope, jadi tanpa ini id milik ram lain bisa lolos.)
     */
    public static function exists(string $tabel, string $kolom = 'id'): Exists
    {
        return Rule::exists($tabel, $kolom)->where('ram_id', self::id());
    }

    /** Aturan "unique" yang hanya membandingkan dengan data ram aktif. */
    public static function unique(string $tabel, string $kolom): Unique
    {
        return Rule::unique($tabel, $kolom)->where('ram_id', self::id());
    }
}
