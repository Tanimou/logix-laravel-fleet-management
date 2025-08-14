<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\TripDataReportResource\Pages;
use App\Filament\User\Resources\TripDataReportResource\Widgets;
use App\Models\TripData;
use App\Models\Vehicle;
use App\Models\TripVendorCompany;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
class TripDataReportResource extends Resource
{
    /* ─────────────────────────────  Meta  ───────────────────────────── */

    protected static ?string $model = TripData::class;

    // navigation defaults (will be overridden dynamically)
    protected static ?string $navigationIcon  = 'heroicon-o-map';
    protected static ?string $navigationGroup = 'Rapports';
    protected static ?string $slug            = 'rapports/trajets';
    protected static ?int    $navigationSort  = 2;                 // après versements

    /** Libellé unique utilisé dans visible_reports */
    private const REPORT_LABEL = 'Rapport de trajets';

    public static function getPluralModelLabel(): string
    {
        return self::REPORT_LABEL;
    }

    /* ───────────────────  Navigation visibility helpers  ────────────── */

    private static function userCanSee(): bool
    {
        $user           = Auth::user();
        $visibleReports = $user->profile->visible_reports ?? [];

        return $user->is_super_user || in_array(self::REPORT_LABEL, $visibleReports, true);
    }

    public static function getNavigationIcon(): ?string
    {
        return self::userCanSee() ? 'heroicon-o-map' : null;
    }

    public static function getNavigationGroup(): ?string
    {
        return self::userCanSee() ? 'Rapports' : null;
    }

    public static function getNavigationLabel(): string
    {
        return self::userCanSee() ? self::REPORT_LABEL : '';
    }

    public static function getNavigationSort(): ?int
    {
        return self::userCanSee() ? self::$navigationSort : null;
    }

    public static function canViewAny(): bool
    {
        return self::userCanSee();
    }

    /* ─────────────────────────────  Form  ───────────────────────────── */

    public static function form(Form $form): Form
    {
        return $form->schema([
            DatePicker::make('startDate')
                ->label('Date de début')
                ->default(now()->startOfMonth())
                ->required(),

            DatePicker::make('endDate')
                ->label('Date de fin')
                ->default(now())
                ->required(),

            Select::make('vehicle_id')
                ->label('Véhicule')
                ->options(fn () =>
                    Vehicle::where('company_account_id', Auth::user()->company_account_id)
                        ->pluck('plate_number', 'id')
                        ->toArray()
                )
                ->searchable()
                ->placeholder('Tous les véhicules'),

            Select::make('vendor_id')
                ->label('Plateforme')
                ->options(fn () =>
                    TripVendorCompany::pluck('name', 'id')->toArray()
                )
                ->searchable()
                ->placeholder('Toutes les plateformes'),

            Select::make('status')
                ->label('Statut')
                ->options([
                    'completed' => 'Terminé',
                    'pending'   => 'En attente',
                    'cancelled' => 'Annulé',
                ])
                ->placeholder('Tous les statuts'),
        ]);
    }

    /* ─────────────────────────────  Table  ──────────────────────────── */

    public static function table(Table $table): Table
    {
        $startDate = request('startDate', now()->startOfMonth()->toDateString());
        $endDate   = request('endDate',   now()->toDateString());

        return $table
            ->query(
                self::getReportQuery(
                    $startDate,
                    $endDate,
                    request('vehicle'),
                    request('vendor'),
                    request('status')
                )
            )
            ->columns([
                TextColumn::make('vehicleInfo.plate_number')->label('Véhicule')->sortable()->searchable(),
                TextColumn::make('driver_name')->label('Conducteur')->sortable()->searchable(),
                TextColumn::make('vendorInfo.name')->label('Plateforme')->sortable()->searchable(),
                TextColumn::make('start_time')->label('Début')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('end_time')->label('Fin')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('distance')->label('Distance (km)')->sortable(),
                TextColumn::make('cost')->label('Coût (FCFA)')->money('XOF')->sortable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'completed' => 'success',
                        'pending'   => 'warning',
                        'cancelled' => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'completed' => 'Terminé',
                        'pending'   => 'En attente',
                        'cancelled' => 'Annulé',
                        default     => $state,
                    })
                    ->sortable(),
            ])
            ->defaultSort('start_time', 'desc');
    }

    /* ───────────────────────  Report Query & helpers  ───────────────── */

    public static function getReportQuery(
        string $startDate,
        string $endDate,
           $vehicleId = null,
        $vendorId  = null,
        $status   = null
    ): Builder {
        $accountId = Auth::user()->company_account_id;

        $query = TripData::query()
            ->with(['vehicleInfo', 'vendorInfo']) // Updated relationship names
            ->where('company', $accountId)
            ->whereBetween('start_time', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ]);

        $vehicleId && $query->where('vehicle', $vehicleId);
        $vendorId  && $query->where('vendor',  $vendorId);
        $status    && $query->where('status',     $status);
        Log::info('TripDataReportResource::getReportQuery', [
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'vehicleId' => $vehicleId,
            'vendorId'  => $vendorId,
            'status'    => $status,
            'accountId' => $accountId,
            'query'     => $query->toSql(),
        ]);
        return $query;
    }

    /* ───────────────────────  Widget Helper Methods  ───────────────── */

    public static function getTotalTripsCount(
        ?string $startDate = null,
        ?string $endDate = null,
        $vehicleId = null,
        $vendorId = null,
        $status = null
    ): int {
        $startDate = $startDate ?: now()->startOfMonth()->toDateString();
        $endDate = $endDate ?: now()->toDateString();
        
        return self::getReportQuery($startDate, $endDate, $vehicleId, $vendorId, $status)->count();
    }

    public static function getTotalDistance(
        ?string $startDate = null,
        ?string $endDate = null,
        $vehicleId = null,
        $vendorId = null,
        $status = null
    ): float {
        $startDate = $startDate ?: now()->startOfMonth()->toDateString();
        $endDate = $endDate ?: now()->toDateString();
        
        return (float) self::getReportQuery($startDate, $endDate, $vehicleId, $vendorId, $status)->sum('distance');
    }

    public static function getTotalCost(
        ?string $startDate = null,
        ?string $endDate = null,
        $vehicleId = null,
        $vendorId = null,
        $status = null
    ): float {
        $startDate = $startDate ?: now()->startOfMonth()->toDateString();
        $endDate = $endDate ?: now()->toDateString();
        
        return (float) self::getReportQuery($startDate, $endDate, $vehicleId, $vendorId, $status)->sum('cost');
    }

    /* ─────────────────────────  Pages & Widgets  ────────────────────── */

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTripDataReports::route('/'),
        ];
    }

    public static function getWidgets(): array
    {
        return [
            Widgets\TripDataReportStatsOverview::class,
        ];
    }

    public static function getRelations(): array
    {
        return [];
    }
}
