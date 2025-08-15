<?php

namespace App\Filament\User\Widgets;

use App\Models\DriverPayment;
use App\Models\DriverAssignment;
use App\Models\VehicleMaintenance;
use App\Models\Remainder;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardStatsWidget extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $user = Auth::user();
        // Recette attendue
        $query = DriverPayment::query();
        if ($user && $user->company_account_id) {
            $query->whereHas('vehicle', function($q) use ($user) {
                $q->where('company_account_id', $user->company_account_id)
                  ->where('vehicle_category', $user->companyAccount->company->vehicle_category ?? null);
            });
        }
        $today = Carbon::today();
        $totalEarnings = $query->whereDate('payment_date', $today)->sum('pay_amount');

        // Versements
        $versementEarnings = DriverPayment::query()
            ->whereIn('status', ['complete', 'completed', 'partially_completed'])
            ->whereDate('payment_date', $today)
            ->when($user && $user->company_account_id, function($q) use ($user) {
                $q->whereHas('vehicle', function($q2) use ($user) {
                    $q2->where('company_account_id', $user->company_account_id)
                       ->where('vehicle_category', $user->companyAccount->company->vehicle_category ?? null);
                });
            })
            ->sum('pay_amount');

        // Véhicules en service
        $vehiclesInActivity = DriverAssignment::query()->where('status', 'active')
            ->when($user && $user->company_account_id, function($q) use ($user) {
                $q->whereHas('vehicle', function($q2) use ($user) {
                    $q2->where('company_account_id', $user->company_account_id)
                       ->where('vehicle_category', $user->companyAccount->company->vehicle_category ?? null);
                });
            })
            ->count();

        // Maintenances en attente
        $vehiclesToMaintain = VehicleMaintenance::query()->whereIn('status', ['scheduled', 'En attente'])
            ->when($user && $user->company_account_id, function($q) use ($user) {
                $q->whereHas('vehicle', function($q2) use ($user) {
                    $q2->where('company_account_id', $user->company_account_id)
                       ->where('vehicle_category', $user->companyAccount->company->vehicle_category ?? null);

                });
            })
            ->where('maintenance_type', 'Maintenance')
            ->count();

        // Maintenances en cours
        $vehiclesInMaintenance = VehicleMaintenance::query()->whereIn('status', ['in progress', 'En cours'])
            ->when($user && $user->company_account_id, function($q) use ($user) {
                $q->whereHas('vehicle', function($q2) use ($user) {
                    $q2->where('company_account_id', $user->company_account_id)
                       ->where('vehicle_category', $user->companyAccount->company->vehicle_category ?? null);
                });
            })
            ->where('maintenance_type', 'Maintenance')

            ->count();

        // Reliquats

        return [
            Stat::make('Recette attendue', number_format($totalEarnings, 0, ',', ' ') . ' FCFA')
                ->description('Total des recettes attendues aujourd\'hui')
                ->color('primary'),
            Stat::make('Versements', number_format($versementEarnings, 0, ',', ' ') . ' FCFA')
                ->description('Total des versements du jour')
                ->color('primary'),
            Stat::make('Véhicules en service', $vehiclesInActivity)
                ->description('Nombre de véhicules actuellement en service')
                ->color('success'),
            Stat::make('Maintenances en attente', $vehiclesToMaintain)
                ->description('Nombre de maintenances à planifier')
                ->color('primary'),
            Stat::make('Maintenances en cours', $vehiclesInMaintenance)
                ->description('Nombre de maintenances en cours')
                ->color('primary'),
        ];
    }
}