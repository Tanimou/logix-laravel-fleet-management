<?php

namespace App\Filament\VehicleOwner\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\VehicleOwner\Widgets\WelcomeWidget;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    
    protected static string $view = 'filament-panels::pages.dashboard';

    public function getTitle(): string 
    {
        return 'Tableau de bord';
    }

    public function getHeading(): string
    {
        return 'Bienvenue sur votre espace propriétaire de véhicule';
    }

    public function getSubheading(): ?string
    {
        return 'Gérez vos informations de véhicule en toute simplicité';
    }

    public function getWidgets(): array
    {
        return [
            WelcomeWidget::class,
        ];
    }
}
