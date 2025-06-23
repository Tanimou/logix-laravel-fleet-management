<?php

namespace App\Filament\User\Resources\TripDataReportResource\Widgets;

use App\Filament\User\Resources\TripDataReportResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Log;

class TripDataReportStatsOverview extends BaseWidget
{
    /** Affichage pleine largeur */
    protected int|string|array $columnSpan = 'full';

    /** Recharge immédiat (pas lazy) */
    protected static bool $isLazy = false;

    /** Rafraîchit lorsque ListTripDataReports émet l’évènement */
    protected $listeners = [
        'trip-data-report-filters-updated' => '$refresh',
    ];

    /**
     *  Construit les tuiles de statistiques
     */
    protected function getStats(): array
    {
        // Paramètres actuels (query-string)
        $startDate  = request()->query('startDate');
        $endDate    = request()->query('endDate');
        $vehicleId  = request()->query('vehicle');
        $vendorId   = request()->query('vendor');
        $status     = request()->query('status');

        // Trace debug (optionnel)
        Log::debug('[TripDataReport] paramètres widget', [
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'vehicleId' => $vehicleId,
            'vendorId'  => $vendorId,
            'status'    => $status,
        ]);

        /* Appel des helpers Resource (à créer si manquants) */
        $totalTrips     = TripDataReportResource::getTotalTripsCount(
            $startDate, $endDate, $vehicleId, $vendorId, $status
        );

        $totalDistance  = TripDataReportResource::getTotalDistance(
            $startDate, $endDate, $vehicleId, $vendorId, $status
        );

        $totalCost      = TripDataReportResource::getTotalCost(
            $startDate, $endDate, $vehicleId, $vendorId, $status
        );

        return [
            Stat::make('Nombre de trajets', number_format($totalTrips, 0, ',', ' '))
                ->icon('heroicon-o-map')
                ->color('primary'),

            Stat::make('Distance totale', number_format($totalDistance, 2, ',', ' ') . ' Km')
                ->icon('heroicon-o-arrows-right-left')
                ->color('info'),

            Stat::make('Revenu total', number_format($totalCost, 0, ',', ' ') . ' FCFA')
                ->icon('heroicon-o-banknotes')
                ->color('success'),
        ];
    }
}
