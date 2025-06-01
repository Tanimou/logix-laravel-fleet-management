<?php

namespace App\Providers;

use App\Models\AdminUsers;
use Filament\Facades\Filament;
use Illuminate\Support\ServiceProvider;

class FilamentAuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // The auth configuration is already set up in config/auth.php
        // and the guard is configured in AdminPanelProvider
        // No additional configuration needed here
    }
}
