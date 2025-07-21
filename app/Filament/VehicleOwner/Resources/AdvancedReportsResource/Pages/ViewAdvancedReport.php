<?php

namespace App\Filament\VehicleOwner\Resources\AdvancedReportsResource\Pages;

use App\Filament\VehicleOwner\Resources\AdvancedReportsResource;
use Filament\Resources\Pages\Page;
use Filament\Actions;

class ViewAdvancedReport extends Page
{
    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.vehicle-owner.pages.reports.view-report';

    public string $type;

    public function mount(string $type): void
    {
        $this->type = $type;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Retour à la liste')
                ->url(AdvancedReportsResource::getUrl('index'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray'),
        ];
    }

    public function getTitle(): string
    {
        return match ($this->type) {
            'fleet_performance' => 'Rapport de Performance de la Flotte',
            'maintenance' => 'Rapport de Maintenance',
            'driver_performance' => 'Rapport de Performance des Conducteurs',
            'fuel_consumption' => 'Rapport de Consommation de Carburant',
            'incidents_security' => 'Rapport d\'Incidents et Sécurité',
            'financial_contract' => 'Rapport Financier par Contrat',
            'vehicle_profitability' => 'Rapport de Rentabilité par Véhicule',
            default => 'Rapport Avancé',
        };
    }

    public function getHeading(): string
    {
        return $this->getTitle();
    }

    public function getSubheading(): ?string
    {
        return match ($this->type) {
            'fleet_performance' => 'Vue d\'ensemble de l\'activité opérationnelle et des revenus',
            'maintenance' => 'Maîtriser les coûts de maintenance et maximiser la disponibilité',
            'driver_performance' => 'Évaluer la performance des conducteurs sur des critères objectifs',
            'fuel_consumption' => 'Suivre et optimiser le premier poste de dépense',
            'incidents_security' => 'Gérer les risques et suivre la résolution des incidents',
            'financial_contract' => 'Transparence financière selon le modèle contractuel',
            'vehicle_profitability' => 'Analyse de rentabilité par véhicule',
            default => null,
        };
    }

    public function getReportUrl(): string
    {
        return match ($this->type) {
            'fleet_performance' => AdvancedReportsResource::getUrl('fleet-performance'),
            'maintenance' => AdvancedReportsResource::getUrl('maintenance'),
            'driver_performance' => AdvancedReportsResource::getUrl('driver-performance'),
            'fuel_consumption' => AdvancedReportsResource::getUrl('fuel-consumption'),
            'incidents_security' => AdvancedReportsResource::getUrl('incidents-security'),
            'financial_contract' => AdvancedReportsResource::getUrl('financial-contract'),
            'vehicle_profitability' => AdvancedReportsResource::getUrl('vehicle-profitability'),
            default => AdvancedReportsResource::getUrl('index'),
        };
    }
}
