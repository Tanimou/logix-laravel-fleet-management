<?php

namespace App\Filament\User\Resources\ReparationReportResource\Widgets;

use App\Filament\User\Resources\ReparationReportResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReparationReportStatsOverview extends BaseWidget
{
   /* render every time we tell it to */
   protected static bool $isLazy = false;
   
   /* properties for filters */
   public string $startDate;
   public string $endDate;
   public ?string $status = null;
   
   public function mount(): void
   {
       // Get parameters from the request directly
       $this->startDate = request('startDate', now()->startOfMonth()->toDateString());
       $this->endDate = request('endDate', now()->toDateString());
       $this->status = request('status');
   }

   protected function getStats(): array
   {        
       return [
           Stat::make('Réparations total', 
               ReparationReportResource::getTotalReparationsCount($this->startDate, $this->endDate, $this->status))
               ->icon('heroicon-o-wrench')
               ->color('primary'),
               
           Stat::make('En attente', 
               ReparationReportResource::getPendingReparationsCount($this->startDate, $this->endDate))
               ->icon('heroicon-o-clock')
               ->color('warning'),
               
           Stat::make('En cours', 
               ReparationReportResource::getInProgressReparationsCount($this->startDate, $this->endDate))
               ->icon('heroicon-o-cog')
               ->color('info'),
               
           Stat::make('Terminées',
               ReparationReportResource::getCompletedReparationsCount($this->startDate, $this->endDate))
               ->icon('heroicon-o-check-circle')
               ->color('success'),
               
           Stat::make('Coût total', 
               number_format(ReparationReportResource::getTotalReparationCost($this->startDate, $this->endDate, $this->status), 0, ',', ' ') . ' FCFA')
               ->icon('heroicon-o-banknotes')
               ->color('danger'),
       ];
   }
}
