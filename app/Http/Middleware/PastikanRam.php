<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Dipasang di semua halaman operasional ram. Memastikan:
 *  - pengguna aktif dan terikat ke sebuah ram,
 *  - ram-nya masih aktif (ram yang ditangguhkan admin langsung terkunci),
 *  - jam & tanggal memakai zona waktu ram itu (WIB/WITA/WIT), bukan zona server.
 * Admin platform diarahkan ke halaman kelola ram.
 */
class PastikanRam
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            Auth::logout();
            return redirect()->route('login');
        }

        if ($user->isSuperadmin() || !$user->ram_id) {
            return redirect()->route('admin.ram.index');
        }

        $ram = $user->ram;
        if (!$ram || !$ram->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Ram ini sedang dinonaktifkan. Hubungi admin platform.',
            ]);
        }

        // Tanggal "hari ini" (harga harian, tutup kasir, nomor tiket) mengikuti zona waktu ram.
        config(['app.timezone' => $ram->zona_waktu]);
        date_default_timezone_set($ram->zona_waktu);

        view()->share('ramAktif', $ram);

        return $next($request);
    }
}
