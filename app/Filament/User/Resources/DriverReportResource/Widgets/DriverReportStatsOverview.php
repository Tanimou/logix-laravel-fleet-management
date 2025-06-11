<?php

namespace App\Filament\User\Resources\DriverReportResource\Widgets;

use App\Filament\User\Resources\DriverReportResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Log;

class DriverReportStatsOverview extends BaseWidget
{
   /* render every time we tell it to */
   protected static bool $isLazy = false;

   /* receive filter values from the list page */
   public string  $startDate;
   public string  $endDate;
   public ?string $driverId   = null;
   public ?string $vehicleId  = null;

   protected $listeners = [
       'driver-report-filters-updated' => 'updateFilters',
   ];

   /* -------------------------------------------------------------------- */
   public function mount(): void
   {
       $this->startDate = request('startDate', now()->startOfMonth()->toDateString());
       $this->endDate   = request('endDate',   now()->toDateString());
       $this->driverId  = request('driver_id');
       $this->vehicleId = request('vehicle_id');
   }

   public function updateFilters(array $payload): void
   {
       $this->startDate = $payload['startDate'];
       $this->endDate   = $payload['endDate'];
       $this->driverId  = $payload['driverId']   ?? null;
       $this->vehicleId = $payload['vehicleId']  ?? null;
    //    Log::info('DriverReportStatsOverview Parameters', [
    //     'startDate' => $startDate,
    //     'endDate' => $endDate,
    //     'driverId' => $driverId,
    //     'vehicleId' => $vehicleId,
    // ]);
       // property changes automatically trigger a re-render
   }

    
    protected function getStats(): array
    {
        // Get parameters from request directly
        // Current filter values come straight from the query-string
        // $startDate  = request()->query('startDate');   // e.g. 2025-06-01
        // $endDate    = request()->query('endDate');     // e.g. 2025-06-04
        // $driverId   = request()->query('driver_id');   // nullable
        // $vehicleId  = request()->query('vehicle_id');
        

        
        return [
            Stat::make('Recette des conducteurs total', 
                number_format(DriverReportResource::getTotalRevenueSum($this->startDate, $this->endDate, $this->driverId, $this->vehicleId), 0, ',', ' ') . ' FCFA')
                ->icon('heroicon-o-banknotes')
                ->color('primary'),
                
            Stat::make('Nombre d\'incidents total', 
                DriverReportResource::getTotalIncidentsCount($this->startDate, $this->endDate, $this->driverId, $this->vehicleId))
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),
                
            Stat::make('Nombre de trajet total', 
                DriverReportResource::getTotalTripsCount($this->startDate, $this->endDate, $this->driverId, $this->vehicleId))
                ->icon('heroicon-o-map')
                ->color('success'),
                
            Stat::make('Kilométrage total',
                DriverReportResource::getTotalDistance($this->startDate, $this->endDate, $this->driverId, $this->vehicleId) . ' Km')
                ->icon('heroicon-o-arrows-right-left')
                ->color('info'),
        ];
    }
}
