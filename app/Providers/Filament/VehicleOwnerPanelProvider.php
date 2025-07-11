<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Filament\VehicleOwner\Pages\Auth\Login;
use App\Filament\VehicleOwner\Pages\Auth\SetupPassword;
use App\Filament\VehicleOwner\Pages\Dashboard;

class VehicleOwnerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('vehicleowner')
            ->path('vehicleowner')
            ->authGuard('vehicleowner')
            ->login(Login::class)
            ->passwordReset(SetupPassword::class)
            ->brandName('LOGIX - Espace Propriétaire')
            ->colors([
                'primary' => Color::Green,
                'secondary' => Color::Teal,
            ])
            ->discoverResources(in: app_path('Filament/VehicleOwner/Resources'), for: 'App\\Filament\\VehicleOwner\\Resources')
            ->discoverPages(in: app_path('Filament/VehicleOwner/Pages'), for: 'App\\Filament\\VehicleOwner\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/VehicleOwner/Widgets'), for: 'App\\Filament\\VehicleOwner\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
