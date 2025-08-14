<?php

namespace App\Filament\User\Widgets;

use App\Models\CompanyAccount;
use App\Models\Vehicle;
use App\Models\Driver;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class CompanyInfoWidget extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $user = Auth::user();
        
        if (!$user || !$user->company_account_id) {
            return [
                Stat::make('Company', 'No company information available')
                    ->description('Please contact your administrator')
                    ->color('danger'),
            ];
        }
        
        $companyAccount = CompanyAccount::with('company')
            ->find($user->company_account_id);
        
        if (!$companyAccount || !$companyAccount->company) {
            return [
                Stat::make('Company', 'Company information not found')
                    ->description('Please contact your administrator')
                    ->color('danger'),
            ];
        }
        
        $company = $companyAccount->company;
        
        return [
            Stat::make('Company', $company->name)
                ->description('Your current company')
                ->color('primary'),
                
            Stat::make('Vehicles', $this->getVehicleCount($companyAccount->id, $user))
                ->description($user->is_super_user ? 'Total véhicules' : 'Véhicules assignés')
                ->color('success'),
                
            Stat::make('Drivers', $this->getDriverCount($companyAccount->id, $user))
                ->description($user->is_super_user ? 'Total conducteurs' : 'Conducteurs assignés')
                ->color('info'),
        ];
    }
    
    private function getVehicleCount(string $companyAccountId, $user): int
    {
        $query = Vehicle::where('company_account_id', $companyAccountId)
            ->where('vehicle_category', $user->companyAccount->company->vehicle_category ?? null);
        
        // If not a super user, only count vehicles from user's profile
        if (!$user->is_super_user && $user->profile) {
            $assignedVehicles = $user->profile->vehicles ?? [];
            // Check if the vehicles are assigned to the user's profile
            return $query->whereIn('id', $assignedVehicles)->count();
        }
        
        return $query->count();
    }
    
    private function getDriverCount(string $companyAccountId, $user): int
    {
        $query = Driver::where('company_account_id', $companyAccountId);
        
        // If not a super user, only count assigned drivers
        if (!$user->is_super_user) {
            $assignedDrivers = $user->assigned_drivers ?? [];
            return $query->whereIn('id', $assignedDrivers)->count();
        }
        
        return $query->count();
    }
}