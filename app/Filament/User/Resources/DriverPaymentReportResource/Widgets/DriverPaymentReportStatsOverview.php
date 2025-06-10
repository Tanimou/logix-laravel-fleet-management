<?php

namespace App\Filament\User\Resources\DriverPaymentReportResource\Widgets;

use App\Filament\User\Resources\DriverPaymentReportResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DriverPaymentReportStatsOverview extends BaseWidget
{
   /* render every time we tell it to */
   protected static bool $isLazy = false;
   
   /* properties for filters */
   public string $startDate;
   public string $endDate;
   public ?string $driver_id = null;
   public ?string $status = null;
   
   public function mount(): void
   {
       // Get parameters from the request directly
       $this->startDate = request('startDate', now()->startOfMonth()->toDateString());
       $this->endDate = request('endDate', now()->toDateString());
       $this->driver_id = request('driver_id');
       $this->status = request('status');
   }

   protected function getStats(): array
   {        
       return [
           Stat::make('Chiffre d\'affaire total', 
               number_format(DriverPaymentReportResource::getTotalBusinessAmount($this->startDate, $this->endDate, $this->driver_id, $this->status), 0, ',', ' ') . ' FCFA')
               ->icon('heroicon-o-currency-dollar')
               ->color('primary'),
               
           Stat::make('Nombre de versements', 
               DriverPaymentReportResource::getTotalPaymentsCount($this->startDate, $this->endDate, $this->driver_id, $this->status))
               ->icon('heroicon-o-document-text')
               ->color('info'),
               

               
           Stat::make('Reste à payer',
               number_format(DriverPaymentReportResource::getTotalRemainingAmount($this->startDate, $this->endDate, $this->driver_id, $this->status), 0, ',', ' ') . ' FCFA')
               ->icon('heroicon-o-credit-card')
               ->color('warning'),
                              
           Stat::make('Versements en attente', 
               DriverPaymentReportResource::getPendingPaymentsCount($this->startDate, $this->endDate, $this->driver_id))
               ->icon('heroicon-o-clock')
               ->color('danger'),
       ];
   }
}
