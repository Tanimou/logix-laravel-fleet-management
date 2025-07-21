<?php

namespace App\Filament\VehicleOwner\Resources\AdvancedReportsResource\Pages;

use App\Filament\VehicleOwner\Resources\AdvancedReportsResource;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;

class AdvancedReportsDashboard extends Page
{
    protected static string $resource = AdvancedReportsResource::class;

    protected static string $view = 'filament.vehicle-owner.pages.advanced-reports-dashboard';

    protected static ?string $title = 'Rapports Avancés';

    protected static ?string $navigationLabel = 'Rapports Avancés';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    public function getAvailableReports(): array
    {
        $user = Auth::user();
        $userRole = 'owner'; // Vehicle owner context

        $reports = [
            [
                'report_type' => 'fleet_performance',
                'title' => 'Performance de la Flotte',
                'description' => 'Vue d\'ensemble de l\'activité opérationnelle et des revenus de la flotte',
                'available_for' => 'both',
                'icon' => 'heroicon-o-chart-bar',
                'color' => 'blue',
                'category' => 'Opérationnel',
                'route' => 'fleet-performance',
            ],
            [
                'report_type' => 'maintenance',
                'title' => 'Rapport de Maintenance',
                'description' => 'Maîtriser les coûts de maintenance et maximiser la disponibilité des véhicules',
                'available_for' => 'both',
                'icon' => 'heroicon-o-wrench-screwdriver',
                'color' => 'green',
                'category' => 'Maintenance',
                'route' => 'maintenance',
            ],
            [
                'report_type' => 'driver_performance',
                'title' => 'Performance des Conducteurs',
                'description' => 'Évaluer la performance des conducteurs sur des critères objectifs',
                'available_for' => 'manager',
                'icon' => 'heroicon-o-users',
                'color' => 'indigo',
                'category' => 'Ressources Humaines',
                'route' => 'driver-performance',
            ],
            [
                'report_type' => 'fuel_consumption',
                'title' => 'Consommation de Carburant',
                'description' => 'Suivre et optimiser le premier poste de dépense',
                'available_for' => 'both',
                'icon' => 'heroicon-o-fire',
                'color' => 'orange',
                'category' => 'Coûts',
                'route' => 'fuel-consumption',
            ],
            [
                'report_type' => 'incidents_security',
                'title' => 'Incidents et Sécurité',
                'description' => 'Gérer les risques en identifiant et en suivant la résolution des incidents',
                'available_for' => 'both',
                'icon' => 'heroicon-o-shield-exclamation',
                'color' => 'red',
                'category' => 'Sécurité',
                'route' => 'incidents-security',
            ],
            [
                'report_type' => 'financial_contract',
                'title' => 'Rapports Financiers par Contrat',
                'description' => 'Assurer une transparence financière totale en fonction du modèle contractuel',
                'available_for' => 'both',
                'icon' => 'heroicon-o-banknotes',
                'color' => 'yellow',
                'category' => 'Finance',
                'route' => 'financial-contract',
            ],
            [
                'report_type' => 'vehicle_profitability',
                'title' => 'Rentabilité des Véhicules',
                'description' => 'Fournir le bilan final : un véhicule est-il profitable ?',
                'available_for' => 'both',
                'icon' => 'heroicon-o-chart-pie',
                'color' => 'purple',
                'category' => 'Analyse',
                'route' => 'vehicle-profitability',
            ],
        ];

        return collect($reports)->filter(function ($report) use ($userRole) {
            return $report['available_for'] === 'both' || 
                   ($report['available_for'] === 'owner' && $userRole === 'owner');
        })->toArray();
    }

    public function getTitle(): string
    {
        return 'Rapports Avancés Logix';
    }

    public function getHeading(): string
    {
        return 'Rapports Avancés';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url()->current() => 'Rapports Avancés',
        ];
    }
}
