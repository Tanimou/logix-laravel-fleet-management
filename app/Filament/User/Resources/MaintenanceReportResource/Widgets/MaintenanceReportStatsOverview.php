<?php

namespace App\Filament\User\Resources\MaintenanceReportResource\Widgets;

use App\Filament\User\Resources\MaintenanceReportResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Log;

class MaintenanceReportStatsOverview extends BaseWidget
{
    // Make widget span full width
    protected int | string | array $columnSpan = 'full';
    
    // Helper method to get filter data
    protected function getFilterData(): array
    {
        // Get directly from request parameters
        return [
            'startDate' => request()->get('startDate', now()->startOfMonth()->format('Y-m-d')),
            'endDate' => request()->get('endDate', now()->format('Y-m-d')),
            'status' => request()->get('status'),
        ];
    }
    
    protected function getStats(): array
    {
        // Get parameters from request directly
        $data = $this->getFilterData();
        
        $startDate = $data['startDate'];
        $endDate = $data['endDate'];
        $status = $data['status'];
        
        Log::info('MaintenanceReportStatsOverview Parameters', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'status' => $status,
        ]);
        
        return [
            Stat::make('Total des maintenances', 
                MaintenanceReportResource::getTotalMaintenancesCount($startDate, $endDate, $status))
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('primary'),
                
            Stat::make('En attente', 
                MaintenanceReportResource::getPendingMaintenancesCount($startDate, $endDate))
                ->icon('heroicon-o-clock')
                ->color('warning'),
                
            Stat::make('En cours', 
                MaintenanceReportResource::getInProgressMaintenancesCount($startDate, $endDate))
                ->icon('heroicon-o-arrow-path')
                ->color('info'),
                
            Stat::make('Terminées',
                MaintenanceReportResource::getCompletedMaintenancesCount($startDate, $endDate))
                ->icon('heroicon-o-check-circle')
                ->color('success'),
                
            Stat::make('Coût total des maintenances',
                number_format(MaintenanceReportResource::getTotalMaintenanceCost($startDate, $endDate, $status), 0, ',', ' ') . ' FCFA')
                ->icon('heroicon-o-banknotes')
                ->color('danger'),
        ];
    }
}
