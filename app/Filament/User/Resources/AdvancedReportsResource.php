<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\AdvancedReportsResource\Pages;
use App\Models\Vehicle;
use App\Models\LeasingContract;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AdvancedReportsResource extends Resource
{
    protected static ?string $model = Vehicle::class; // Modèle de base (non utilisé directement)

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Rapports';
    protected static ?string $navigationLabel = 'Rapports Avancés';
    protected static ?string $modelLabel = 'Rapport Avancé';
    protected static ?string $pluralModelLabel = 'Rapports Avancés';
    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false; // Pas de création directe
    }

    public static function canEdit($record): bool
    {
        return false; // Pas d'édition
    }

    public static function canDelete($record): bool
    {
        return false; // Pas de suppression
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            // Pas de formulaire nécessaire
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('report_type')
                    ->label('Type de Rapport')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'fleet_performance' => 'Performance de la Flotte',
                        'maintenance' => 'Maintenance',
                        'driver_performance' => 'Performance des Conducteurs',
                        'fuel_consumption' => 'Consommation de Carburant',
                        'incidents_security' => 'Incidents et Sécurité',
                        'financial_contract' => 'Financier par Contrat',
                        'vehicle_profitability' => 'Rentabilité par Véhicule',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'fleet_performance' => 'success',
                        'maintenance' => 'warning',
                        'driver_performance' => 'info',
                        'fuel_consumption' => 'danger',
                        'incidents_security' => 'danger',
                        'financial_contract' => 'success',
                        'vehicle_profitability' => 'primary',
                        default => 'gray',
                    }),
                    
                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->wrap(),
                    
                Tables\Columns\TextColumn::make('available_for')
                    ->label('Disponible pour')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'manager' => 'Gestionnaire de Flotte',
                        'owner' => 'Propriétaire de Véhicule',
                        'both' => 'Gestionnaire et Propriétaire',
                        default => $state,
                    })
                    ->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('available_for')
                    ->label('Disponible pour')
                    ->options([
                        'manager' => 'Gestionnaire de Flotte',
                        'owner' => 'Propriétaire de Véhicule',
                        'both' => 'Les deux',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('view_report')
                    ->label('Voir le Rapport')
                    ->icon('heroicon-o-eye')
                    ->url(fn (array $record): string => static::getUrl('view', ['type' => $record['report_type']]))
                    ->openUrlInNewTab(false),
            ])
            ->bulkActions([
                // Pas d'actions en bloc nécessaires
            ]);
    }

    public static function getPages(): array
    {
        $pages = [
            'index' => Pages\ListAdvancedReports::route('/'),
            'view' => Pages\ViewAdvancedReport::route('/view/{type}'),
            'fleet-performance' => Pages\FleetPerformanceReport::route('/fleet-performance'),
            'maintenance' => Pages\MaintenanceReport::route('/maintenance'),
            'driver-performance' => Pages\DriverPerformanceReport::route('/driver-performance'),
            'fuel-consumption' => Pages\FuelConsumptionReport::route('/fuel-consumption'),
            'incidents-security' => Pages\IncidentsSecurityReport::route('/incidents-security'),
            'vehicle-profitability' => Pages\VehicleProfitabilityReport::route('/vehicle-profitability'),
            // Always register the financial contract route, but control access in the page class
            'financial-contract' => Pages\FinancialContractReport::route('/financial-contract'),
        ];

        return $pages;
    }

    public static function getEloquentQuery(): Builder
    {
        // Retourner une query vide car nous gérons les données différemment
        return parent::getEloquentQuery()->whereRaw('1=0');
    }

    /**
     * Get available reports based on user role
     */
    public static function getAvailableReports(): array
    {
        $user = Auth::user();
        $userRole = $user && $user->is_super_user ? 'manager' : 'user';
        
        // Check company contract type for conditional reports
        $companyAccount = $user ? $user->companyAccount : null;
        $contractType = $companyAccount && $companyAccount->company 
            ? $companyAccount->company->contract_type 
            : null;

        $reports = [
            [
                'report_type' => 'fleet_performance',
                'title' => 'Performance de la Flotte',
                'description' => 'Vue d\'ensemble de l\'activité opérationnelle et des revenus de la flotte',
                'available_for' => 'manager',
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

        // Add financial contract report only for companies with leasing contract type
        if ($contractType === \App\Enums\ContractTypeEnum::LEASING) {
            $reports[] = [
                'report_type' => 'financial_contract',
                'title' => 'Rapports Financiers par Contrat',
                'description' => 'Assurer une transparence financière totale pour les contrats de location',
                'available_for' => 'both',
                'icon' => 'heroicon-o-banknotes',
                'color' => 'yellow',
                'category' => 'Finance',
                'route' => 'financial-contract',
            ];
        }
        if ($contractType === \App\Enums\ContractTypeEnum::MANAGEMENT) {
            $reports[] = [
                'report_type' => 'driver_performance',
                'title' => 'Performance des Conducteurs',
                'description' => 'Évaluer la performance des conducteurs sur des critères objectifs',
                'available_for' => 'manager',
                'icon' => 'heroicon-o-users',
                'color' => 'indigo',
                'category' => 'Ressources Humaines',
                'route' => 'driver-performance',
            ];

        }

        return collect($reports)->filter(function ($report) use ($userRole) {
            return $report['available_for'] === 'both' || 
                   ($report['available_for'] === 'manager' && $userRole === 'manager');
        })->toArray();
    }

    public static function canViewAny(): bool
    {
        return Auth::check();
    }
}
