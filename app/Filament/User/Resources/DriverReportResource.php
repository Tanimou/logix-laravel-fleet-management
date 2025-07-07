<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\DriverReportResource\Pages;
use App\Models\Driver;
use App\Services\ReportsService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ClaimNotice;
use App\Models\TripData;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Log;

class DriverReportResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    
    protected static ?string $navigationGroup = 'Rapports';
    
    protected static ?string $navigationLabel = 'Rapport des conducteurs';
    
    protected static ?int $navigationSort = 1;
    
    protected static ?string $slug = 'rapports/conducteurs';
    public static function getPluralModelLabel(): string
    {
        return 'Rapport de conducteurs';
    }

    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de conducteurs', $visible_reports)|| $user->is_super_user) {
            return 'heroicon-o-document-chart-bar';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de conducteurs', $visible_reports)|| $user->is_super_user) {
            return 'Rapports';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de conducteurs', $visible_reports)|| $user->is_super_user) {
            return 'Rapport de conducteurs';
        }

        return '';
    }

    public static function getNavigationSort(): ?int
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        if (in_array('Rapport de conducteurs', $visible_reports)|| $user->is_super_user) {
            return 1;
        }

        return null;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $user_profile = $user->profile;
        $visible_reports = $user_profile ? $user_profile->visible_reports : [];


        return in_array('Rapport de conducteurs', $visible_reports)|| $user->is_super_user;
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
                        $companyAccountId = Auth::user()->company_account_id;
                        return Driver::where('company_account_id', $companyAccountId)
                            ->get()
                            ->pluck('full_name', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload()
                    ->placeholder('Tous les conducteurs'),
                    
                Select::make('vehicle_id')
                    ->label('Véhicule')
                    ->options(function () {
                        $companyAccountId = Auth::user()->company_account_id;
                        return Vehicle::where('company_account_id', $companyAccountId)
                            ->get()
                            ->pluck('plate_number', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload()
                    ->placeholder('Tous les véhicules'),
            ]);
    }

    public static function table(Table $table): Table
    {
        $startDate = request()->get('startDate', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request()->get('endDate', now()->format('Y-m-d'));
        $selectedDriver = request()->get('driver_id');
        $selectedVehicle = request()->get('vehicle_id');
        Log::info('DriverReportResource', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedDriver' => $selectedDriver,
            'selectedVehicle' => $selectedVehicle,
        ]);
        
        return $table
            ->query(self::getReportQuery($startDate, $endDate, $selectedDriver, $selectedVehicle))
            ->columns([
                TextColumn::make('date')
                    ->label('Date')
                    ->sortable(),
                TextColumn::make('driver_name')
                    ->label('Conducteur')
                    ->sortable(),
                TextColumn::make('vehicle_plate')
                    ->label('Véhicule')
                    ->sortable(),
                TextColumn::make('revenue')
                    ->label('Montant total (FCFA)')
                    ->money('XOF')
                    ->sortable(),
                TextColumn::make('revenue_remaining')
                    ->label('Montant total restant (FCFA)')
                    ->money('XOF')
                    ->sortable(),
                TextColumn::make('trips')
                    ->label('Total courses')
                    ->sortable(),
                TextColumn::make('incidents')
                    ->label('Total incidents')
                    ->sortable(),
                TextColumn::make('distance')
                    ->label('Distance')
                    ->suffix(' Km')
                    ->sortable(),
            ])
            ->defaultSort('date', 'desc');
    }
    
    public static function getReportQuery($startDate, $endDate, $selectedDriver = null, $selectedVehicle = null): Builder
    {
        $companyAccountId = Auth::user()->company_account_id;
        
        // Create temporary table with our results
        $tempTable = 'temp_driver_report_' . md5(uniqid());
        
        // Create table with appropriate columns
        DB::statement("
            CREATE TEMPORARY TABLE {$tempTable} (
                id SERIAL PRIMARY KEY,
                date DATE,
                driver_id VARCHAR(255),
                vehicle_id VARCHAR(255),
                driver_name VARCHAR(255),
                vehicle_plate VARCHAR(255),
                revenue DECIMAL(10,2),
                revenue_remaining DECIMAL(10,2),
                trips INTEGER,
                incidents INTEGER,
                distance DECIMAL(10,2)
            )
        ");
        
        // Get base payment data
        $query = DB::table('driverpayment')
            ->join('driver', 'driverpayment.driver_id', '=', 'driver.id')
            ->join('vehicle', 'driverpayment.vehicle_id', '=', 'vehicle.id')
            ->where('driver.company_account_id', $companyAccountId)
            ->whereBetween('driverpayment.payment_date', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ])
            ->select([
                DB::raw('DATE(driverpayment.payment_date) as date'),
                DB::raw('driver.id as driver_id'),
                DB::raw('vehicle.id as vehicle_id'), 
                DB::raw('driver.full_name as driver_name'),
                DB::raw('vehicle.plate_number as vehicle_plate'),
                DB::raw('COALESCE(SUM(driverpayment.pay_amount), 0) as revenue'),
                DB::raw('COALESCE(SUM(driverpayment.left_amount), 0) as revenue_remaining')
            ]);
            
        // Apply filters
        if ($selectedDriver) {
            $query->where('driver.id', $selectedDriver);
        }
        
        if ($selectedVehicle) {
            $query->where('vehicle.id', $selectedVehicle);
        }
        
        $baseResults = $query->groupBy(
            DB::raw('DATE(driverpayment.payment_date)'),
            'driver.id',
            'vehicle.id',
            'driver.full_name',
            'vehicle.plate_number'
        )->get();
        
        // Insert data into temp table
        // 1. Create temp table for trips count
        $tempTripsTable = 'temp_trips_' . md5(uniqid());
        DB::statement("
            CREATE TEMPORARY TABLE {$tempTripsTable} (
            date DATE,
            driver_id VARCHAR(255),
            vehicle_id VARCHAR(255),
            trips INTEGER
            )
        ");

        $tripsQuery = DB::table('tripdata')
            ->join('driverassignment', 'tripdata.vehicle', '=', 'driverassignment.vehicle_id')
            ->select([
            DB::raw('DATE(tripdata.start_time) as date'),
            'driverassignment.driver_id',
            'tripdata.vehicle as vehicle_id',
            DB::raw('COUNT(*) as trips')
            ])
            ->whereBetween('tripdata.start_time', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
            ])
            ->whereIn('driverassignment.driver_id', function ($query) use ($companyAccountId) {
                $query->select('id')
                    ->from('driver')
                    ->where('company_account_id', $companyAccountId);
            });

        if ($selectedDriver) {
            $tripsQuery->where('driverassignment.driver_id', $selectedDriver);
        }
        if ($selectedVehicle) {
            $tripsQuery->where('tripdata.vehicle', $selectedVehicle);
        }

        $tripsResults = $tripsQuery
            ->groupBy(
            DB::raw('DATE(tripdata.start_time)'),
            'driverassignment.driver_id',
            'tripdata.vehicle'
            )
            ->get();

        foreach ($tripsResults as $row) {
            DB::table($tempTripsTable)->insert([
            'date' => $row->date,
            'driver_id' => $row->driver_id,
            'vehicle_id' => $row->vehicle_id,
            'trips' => $row->trips,
            ]);
        }

        // 2. Create temp table for incidents (ClaimNotice)
        $tempIncidentsTable = 'temp_incidents_' . md5(uniqid());
        DB::statement("
            CREATE TEMPORARY TABLE {$tempIncidentsTable} (
            date DATE,
            driver_id VARCHAR(255),
            vehicle_id VARCHAR(255),
            incidents INTEGER
            )
        ");

        $incidentsQuery = DB::table('claimnotice')
            ->select([
            DB::raw('DATE(claim_date) as date'),
            'driver_id',
            'vehicle_id',
            DB::raw('COUNT(*) as incidents')
            ])
            ->whereBetween('claim_date', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
            ])
            ->whereIn('vehicle_id', function ($query) use ($companyAccountId) {
                $query->select('id')
                    ->from('vehicle')
                    ->where('company_account_id', $companyAccountId);
            });

        if ($selectedDriver) {
            $incidentsQuery->where('driver_id', $selectedDriver);
        }
        if ($selectedVehicle) {
            $incidentsQuery->where('vehicle_id', $selectedVehicle);
        }

        $incidentsResults = $incidentsQuery
            ->groupBy(
            DB::raw('DATE(claim_date)'),
            'driver_id',
            'vehicle_id'
            )
            ->get();

        foreach ($incidentsResults as $row) {
            DB::table($tempIncidentsTable)->insert([
            'date' => $row->date,
            'driver_id' => $row->driver_id,
            'vehicle_id' => $row->vehicle_id,
            'incidents' => $row->incidents,
            ]);
        }

        // 3. Create temp table for distance
        $tempDistanceTable = 'temp_distance_' . md5(uniqid());
        DB::statement("
            CREATE TEMPORARY TABLE {$tempDistanceTable} (
            date DATE,
            driver_id VARCHAR(255),
            vehicle_id VARCHAR(255),
            distance DECIMAL(10,2)
            )
        ");

        $distanceQuery = DB::table('tripdata')
            ->join('driverassignment', 'tripdata.vehicle', '=', 'driverassignment.vehicle_id')
            ->select([
            DB::raw('DATE(tripdata.start_time) as date'),
            'driverassignment.driver_id',
            'tripdata.vehicle as vehicle_id',
            DB::raw('COALESCE(SUM(tripdata.distance), 0) as distance')
            ])
            ->whereBetween('tripdata.start_time', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
            ])
            ->whereIn('driverassignment.driver_id', function ($query) use ($companyAccountId) {
                $query->select('id')
                    ->from('driver')
                    ->where('company_account_id', $companyAccountId);
            });
        if ($selectedDriver) {
            $distanceQuery->where('driverassignment.driver_id', $selectedDriver);
        }
        if ($selectedVehicle) {
            $distanceQuery->where('tripdata.vehicle', $selectedVehicle);
        }

        $distanceResults = $distanceQuery
            ->groupBy(
            DB::raw('DATE(tripdata.start_time)'),
            'driverassignment.driver_id',
            'tripdata.vehicle'
            )
            ->get();

        foreach ($distanceResults as $row) {
            DB::table($tempDistanceTable)->insert([
            'date' => $row->date,
            'driver_id' => $row->driver_id,
            'vehicle_id' => $row->vehicle_id,
            'distance' => round($row->distance, 2),
            ]);
        }

        // 4. Insert into main temp table by joining all temp tables
        foreach ($baseResults as $record) {
            // Get trips
            $trips = DB::table($tempTripsTable)
            ->where('date', $record->date)
            ->where('driver_id', $record->driver_id)
            ->where('vehicle_id', $record->vehicle_id)
            ->value('trips') ?? 0;

            // Get incidents
            $incidents = DB::table($tempIncidentsTable)
            ->where('date', $record->date)
            ->where('driver_id', $record->driver_id)
            ->where('vehicle_id', $record->vehicle_id)
            ->value('incidents') ?? 0;

            // Get distance
            $distance = DB::table($tempDistanceTable)
            ->where('date', $record->date)
            ->where('driver_id', $record->driver_id)
            ->where('vehicle_id', $record->vehicle_id)
            ->value('distance') ?? 0;

            DB::table($tempTable)->insert([
            'date' => $record->date,
            'driver_id' => $record->driver_id,
            'vehicle_id' => $record->vehicle_id,
            'driver_name' => $record->driver_name,
            'vehicle_plate' => $record->vehicle_plate,
            'revenue' => $record->revenue,
            'revenue_remaining' => $record->revenue_remaining,
            'trips' => $trips,
            'incidents' => $incidents,
            'distance' => $distance,
            ]);
        }

        // Build query from temp table
        return Driver::query()
            ->from($tempTable)
            ->select('*')
            ->orderBy('date', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDriverReports::route('/'),
        ];
    }
    
    public static function getTotalRevenueSum($startDate, $endDate, $driverId = null, $vehicleId = null): int
    {
        return ReportsService::getDriverTotalRevenue(
            $startDate,
            $endDate,
            $driverId,
            $vehicleId,
            Auth::user()->company_account_id
        );
    }
    
    public static function getTotalIncidentsCount($startDate, $endDate, $driverId = null, $vehicleId = null): int
    {
        return ReportsService::getIncidentsCount(
            $startDate,
            $endDate,
            $driverId,
            $vehicleId,
            Auth::user()->company_account_id
        );
    }
    
    public static function getTotalTripsCount($startDate, $endDate, $driverId = null, $vehicleId = null): int
    {
        return ReportsService::getTripsCount(
            $startDate,
            $endDate,
            $driverId,
            $vehicleId,
            Auth::user()->company_account_id
        );
    }
    
    public static function getTotalDistance($startDate, $endDate, $driverId = null, $vehicleId = null): float
    {
        return ReportsService::getTotalDistance(
            $startDate,
            $endDate,
            $driverId,
            $vehicleId,
            Auth::user()->company_account_id
        );
    }
    public static function getData()
    {
        $startDate = request()->get('startDate', now()->startOfMonth()->format('Y-m-d'));
        $endDate = request()->get('endDate', now()->format('Y-m-d'));
        $selectedDriver = request()->query('driver_id');
        $selectedVehicle = request()->query('vehicle_id');
        Log::info('DriverReportResource getData', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedDriver' => $selectedDriver,
            'selectedVehicle' => $selectedVehicle,
        ]);
        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'driver_id' => $selectedDriver,
            'vehicle_id' => $selectedVehicle,
        ];
    }
}
