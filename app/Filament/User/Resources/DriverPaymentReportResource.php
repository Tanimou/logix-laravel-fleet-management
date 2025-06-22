<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\DriverPaymentReportResource\Pages;
use App\Filament\User\Resources\DriverPaymentReportResource\Widgets;
use App\Models\DriverPayment;
use App\Models\Driver;
use App\Models\Vehicle;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DriverPaymentReportResource extends Resource
{
    protected static ?string $model = DriverPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    
    protected static ?string $navigationGroup = 'Rapports';
    
    protected static ?string $navigationLabel = 'Rapport des versements';
    
    protected static ?int $navigationSort = 4;
    
    protected static ?string $slug = 'rapports/versements';
    public static function getPluralModelLabel(): string
    {
        return 'Rapport de versements';
    }
    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de versements', $visible_reports) || $user->is_super_user) {
            return 'heroicon-o-banknotes';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de versements', $visible_reports) || $user->is_super_user) {
            return 'Rapports';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de versements', $visible_reports) || $user->is_super_user) {
            return 'Rapport de versements';
        }

        return '';
    }

    public static function getNavigationSort(): ?int
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de versements', $visible_reports) || $user->is_super_user) {
            return 1;
        }

        return null;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        return in_array('Rapport de versements', $visible_reports) || $user->is_super_user;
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
                    
                Select::make('driver_id')
                    ->label('Conducteur')
                    ->options(function () {
                        return Driver::where('company_account_id', Auth::user()->company_account_id)
                            ->pluck('full_name', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->placeholder('Tous les conducteurs'),
                
                Select::make('status')
                    ->label('Statut')
                    ->options([
                        'completed' => 'Payé',
                        'pending' => 'En attente',
                        'failed' => 'Echoué',
                    ])
                    ->placeholder('Tous les statuts'),
            ]);
    }

    public static function table(Table $table): Table
    {
        $startDate = request()->get('startDate', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request()->get('endDate', now()->format('Y-m-d'));
        $driverId = request()->get('driver_id');
        $status = request()->get('status');
        
        return $table
            //->query(self::getReportQuery($startDate, $endDate, $driverId, $status))
            ->columns([
                TextColumn::make('driver.full_name')
                    ->label('Conducteur')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('payment_date')
                    ->label('Date de paiement')
                    ->date()
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Méthode de paiement')
                    ->searchable(),
                TextColumn::make('minimum_amount')
                    ->label('Montant minimum (FCFA)')
                    ->money('XOF')
                    ->sortable(),
                TextColumn::make('maximum_amount')
                    ->label('Montant maximum (FCFA)')
                    ->money('XOF')
                    ->sortable(),
                TextColumn::make('pay_amount')
                    ->label('Montant payé (FCFA)')
                    ->money('XOF')
                    ->sortable(),
                TextColumn::make('left_amount')
                    ->label('Reste à payer (FCFA)')
                    ->money('XOF')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completed' => 'Payé',
                        'pending' => 'En attente',
                        'failed' => 'Echoué',
                        default => $state,
                    })
                    ->sortable(),
            ])
            ->defaultSort('payment_date', 'desc');
    }
    
    public static function getReportQuery($startDate, $endDate, $driverId = null, $status = null): Builder
    {
        $companyAccountId = Auth::user()->company_account_id;
        
        $query = DriverPayment::query()
            ->whereHas('driver', function ($query) use ($companyAccountId) {
                $query->where('company_account_id', $companyAccountId);
            })
            ->whereBetween('payment_date', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ]);
            
        // Filter by driver if selected
        if ($driverId) {
            $query->where('driver_id', $driverId);
        }
            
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
            'index' => Pages\ListDriverPaymentReports::route('/'),
        ];
    }
    
    public static function getWidgets(): array
    {
        return [
            Widgets\DriverPaymentReportStatsOverview::class,
        ];
    }
    
    // Helper methods for the stats widget
    public static function getTotalPaymentsCount($startDate, $endDate, $driverId = null, $status = null): int
    {
        return self::getReportQuery($startDate, $endDate, $driverId, $status)->count();
    }
    
    public static function getPaidPaymentsCount($startDate, $endDate, $driverId = null): int
    {
        return self::getReportQuery($startDate, $endDate, $driverId, 'completed')->count();
    }
    
    public static function getPendingPaymentsCount($startDate, $endDate, $driverId = null): int
    {
        return self::getReportQuery($startDate, $endDate, $driverId, 'pending')->count();
    }
    
    public static function getTotalPaidAmount($startDate, $endDate, $driverId = null, $status = null): float
    {
        return self::getReportQuery($startDate, $endDate, $driverId, $status)->sum('pay_amount') ?? 0;
    }
    
    public static function getTotalRemainingAmount($startDate, $endDate, $driverId = null, $status = null): float
    {
        return self::getReportQuery($startDate, $endDate, $driverId, $status)->sum('left_amount') ?? 0;
    }
    
    public static function getTotalBusinessAmount($startDate, $endDate, $driverId = null, $status = null): float
    {
        return self::getReportQuery($startDate, $endDate, $driverId, $status)->sum('minimum_amount') ?? 0;
    }
}
