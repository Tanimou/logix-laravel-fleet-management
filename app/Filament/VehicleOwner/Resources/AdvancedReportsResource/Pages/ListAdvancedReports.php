<?php

namespace App\Filament\VehicleOwner\Resources\AdvancedReportsResource\Pages;

use App\Filament\VehicleOwner\Resources\AdvancedReportsResource;
use Filament\Resources\Pages\Page;
use Filament\Actions;
use Filament\Notifications\Notification;

class ListAdvancedReports extends Page
{
    protected static string $resource = AdvancedReportsResource::class;
    
    protected static string $view = 'filament.vehicle-owner.pages.advanced-reports-dashboard';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_all')
                ->label('Exporter tous les rapports')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    // Logic pour exporter tous les rapports
                    Notification::make()
            ->title('Export en cours de préparation...')
            ->success()
            ->send();
                }),
        ];
    }

    public function getTitle(): string
    {
        return 'Rapports Avancés';
    }

    public function getHeading(): string
    {
        return 'Tableau de Bord des Rapports Avancés';
    }

    public function getSubheading(): ?string
    {
        return 'Analysez vos données métier avec des rapports détaillés et actionnables';
    }

    /**
     * Get available reports for the dashboard
     */
    public function getAvailableReports(): array
    {
        return AdvancedReportsResource::getAvailableReports();
    }
}
