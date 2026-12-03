<?php

namespace App\Providers;

use App\Http\Middleware\PastikanRam;
use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use App\Support\RamAktif;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Route::aliasMiddleware('role', RoleMiddleware::class);
        Route::aliasMiddleware('ram', PastikanRam::class);

        // {user} di halaman Pengguna hanya boleh pengguna dari ram yang sama (User tidak punya global scope).
        // Admin platform memakai route yang berbeda (admin/ram/{ram}/users/{user}) dan memeriksa sendiri.
        Route::bind('user', function ($value, $route) {
            $query = User::query();
            if (!str_starts_with((string) $route->getName(), 'admin.')) {
                $query->where('ram_id', RamAktif::id() ?? 0);
            }
            return $query->findOrFail($value);
        });
        Paginator::useTailwind();
        Carbon::setLocale('id');

        // @rp($x) -> Rp 1.234.000 ; @kg($x) -> 1.234 kg ; @tgl($x) -> 29 Nov 2026
        Blade::directive('rp', fn ($e) => "<?php echo \\App\\Support\\Fmt::rp($e); ?>");
        Blade::directive('kg', fn ($e) => "<?php echo \\App\\Support\\Fmt::kg($e); ?>");
        Blade::directive('tgl', fn ($e) => "<?php echo \\App\\Support\\Fmt::tgl($e); ?>");
    }
}
