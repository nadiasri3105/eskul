<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Format an amount as Indonesian Rupiah currency, no decimals.
        // Usage in Blade: @rupiah($value)
        Blade::directive('rupiah', function ($expression) {
            return "<?php echo 'Rp ' . number_format((float) ($expression), 0, ',', '.'); ?>";
        });

        // Role-based authorization gates (PRD: use Gates/Policies for RBAC).
        Gate::define('role-bendahara', fn (User $user) => $user->isBendahara());
        Gate::define('role-wali', fn (User $user) => $user->isWali());
        Gate::define('role-kepala-sekolah', fn (User $user) => $user->isKepalaSekolah());
    }
}
