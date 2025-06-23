<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ReparationReportResource\Pages;
use App\Filament\User\Resources\ReparationReportResource\Widgets;
use App\Models\VehicleMaintenance;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ReparationReportResource extends Resource
{
    protected static ?string $model = VehicleMaintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench';
    
    protected static ?string $navigationGroup = 'Rapports';
    
    protected static ?string $navigationLabel = 'Rapport de réparation';
    
    protected static ?int $navigationSort = 3;
    
    protected static ?string $slug = 'rapports/reparations';
    public static function getPluralModelLabel(): string
    {
        return 'Rapport de réparation';
    }
        public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de réparation', $visible_reports) || $user->is_super_user) {
            return 'heroicon-o-wrench';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de réparation', $visible_reports) || $user->is_super_user) {
            return 'Rapports';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de réparation', $visible_reports) || $user->is_super_user) {
            return 'Rapport de réparation';
        }

        return '';
    }

    public static function getNavigationSort(): ?int
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de réparation', $visible_reports) || $user->is_super_user) {
            return 1;
        }

        return null;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        return in_array('Rapport de réparation', $visible_reports) || $user->is_super_user;
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('startDate')
                    ->label('Date de début')
                    ->default(now()->startOfMonth())
                    ->required(),
                
                DatePicker::make('endDate')
                    ->label('Date de fin')
                    ->default(now())
                    ->required(),
                    
                Select::make('status')
                    ->label('Statut')
                    ->options([
                        'En attente' => 'En attente',
                        'En cours' => 'En cours',
                        'Terminé' => 'Terminé',
                    ])
                    ->placeholder('Tous les statuts'),
            ]);
    }

    public static function table(Table $table): Table
    {
        $startDate = request()->get('startDate', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request()->get('endDate', now()->format('Y-m-d'));
        $status = request()->get('status');
        
        return $table
            ->query(self::getReportQuery($startDate, $endDate, $status))
            ->columns([
                TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('maintenanceGarage.name')
                    ->label('Garage')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('maintenance_start_date')
                    ->label('Date de début')
                    ->date()
                    ->sortable(),
                TextColumn::make('maintenance_end_date')
                    ->label('Date de fin')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'En attente' => 'warning',
                        'En cours' => 'info',
                        'Terminé' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('motif')
                    ->label('Motif')
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('maintenance_cost')
                    ->label('Coût (FCFA)')
                    ->money('XOF')
                    ->sortable(),
            ])
            ->defaultSort('maintenance_start_date', 'desc');
    }
    
    public static function getReportQuery($startDate, $endDate, $status = null): Builder
    {
        $companyAccountId = Auth::user()->company_account_id;
        
        $query = VehicleMaintenance::query()
            ->where('maintenance_type', 'Reparation')
            ->whereHas('vehicle', function ($query) use ($companyAccountId) {
                $query->where('company_account_id', $companyAccountId);
            })
            ->whereBetween('maintenance_start_date', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ]);
            
        // Apply status filter if provided
        if ($status) {
            $query->where('status', $status);
        }
        
        return $query;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReparationReports::route('/'),
        ];
    }
    
    public static function getWidgets(): array
    {
        return [
            Widgets\ReparationReportStatsOverview::class,
        ];
    }
    
    // Helper methods for the stats widget
    public static function getTotalReparationsCount($startDate, $endDate, $status = null): int
    {
        return self::getReportQuery($startDate, $endDate, $status)->count();
    }
    
    public static function getPendingReparationsCount($startDate, $endDate): int
    {
        return self::getReportQuery($startDate, $endDate, 'En attente')->count();
    }
    
    public static function getInProgressReparationsCount($startDate, $endDate): int
    {
        return self::getReportQuery($startDate, $endDate, 'En cours')->count();
    }
    
    public static function getCompletedReparationsCount($startDate, $endDate): int
    {
        return self::getReportQuery($startDate, $endDate, 'Terminé')->count();
    }
    
    public static function getTotalReparationCost($startDate, $endDate, $status = null): float
    {
        return self::getReportQuery($startDate, $endDate, $status)->sum('maintenance_cost') ?? 0;
    }
}
