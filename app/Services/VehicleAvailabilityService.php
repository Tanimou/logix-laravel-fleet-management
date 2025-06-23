<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\Fleet;
use App\Models\VehicleContract;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Collection;

class VehicleAvailabilityService
{
    /**
     * Get vehicles filtered by user profile and company account
     */
    public static function getFilteredVehicles(bool $isActive = true): Collection
    {
        $user = Auth::user();
        $companyAccountId = $user->company_account_id;

        // Start with vehicles for this company
        $query = Vehicle::where('company_account_id', $companyAccountId);
        
        if ($isActive) {
            $query->where('is_active', true);
        }

        // If user is not super_user, filter by user's profile vehicles
        if (!$user->is_super_user && $user->profile_id && !empty($user->profile->vehicles)) {
            $vehicleIds = $user->profile->vehicles;
            $query->whereIn('id', $vehicleIds);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get vehicles that are available for contract assignment
     * 
     * A vehicle is available if:
     * 1. It's not assigned to any active or draft contract
     * 2. Or it's only assigned to expired/inactive contracts
     * 3. Or it's assigned to the current contract being edited (if provided)
     */
    public static function getAvailableVehicles(?string $currentContractId = null): Collection
    {
        // Get all filtered vehicles
        $allVehicles = self::getFilteredVehicles();
        
        // Get vehicles that are in active or draft contracts
        $unavailableVehicleIds = self::getUnavailableVehicleIds($currentContractId);
        
        // Filter out unavailable vehicles
        return $allVehicles->filter(function ($vehicle) use ($unavailableVehicleIds) {
            return !in_array($vehicle->id, $unavailableVehicleIds);
        });
    }

    /**
     * Get IDs of vehicles that are unavailable for new contract assignments
     */
    public static function getUnavailableVehicleIds(?string $currentContractId = null): array
    {
        $user = Auth::user();
        $companyAccountId = $user->company_account_id;
        
        // Get fleets associated with active or draft contracts
        $fleetsQuery = Fleet::where('company_account_id', $companyAccountId)
            ->whereHas('vehicleContract', function ($query) {
                $query->whereIn('status', ['active', 'draft']);
            });
            
        // If we're editing a contract, exclude its fleet from unavailable vehicles
        if ($currentContractId) {
            $fleetsQuery->where('vehicle_contract_id', '!=', $currentContractId);
        }
        
        $fleets = $fleetsQuery->get();
        
        $unavailableVehicleIds = [];
        foreach ($fleets as $fleet) {
            if (!empty($fleet->vehicle_ids)) {
                $unavailableVehicleIds = array_merge($unavailableVehicleIds, $fleet->vehicle_ids);
            }
        }
        
        return array_unique($unavailableVehicleIds);
    }

    /**
     * Get available vehicles as options array for select components
     */
    public static function getAvailableVehicleOptions(?string $currentContractId = null): array
    {
        $vehicles = self::getAvailableVehicles($currentContractId);
        $options = [];
        
        foreach ($vehicles as $vehicle) {
            $plateNumber = $vehicle->plate_number === 'PNP' 
                ? $vehicle->temporary_plate_number 
                : $vehicle->plate_number;
                
            $options[$vehicle->id] = $plateNumber;
        }
        
        return $options;
    }

    /**
     * Get option labels for selected vehicle IDs (used for form display)
     */
    public static function getVehicleOptionLabels(array $vehicleIds): array
    {
        $vehicles = Vehicle::whereIn('id', $vehicleIds)->get();
        $labels = [];
        
        foreach ($vehicles as $vehicle) {
            $plateNumber = $vehicle->plate_number === 'PNP'
                ? $vehicle->temporary_plate_number
                : $vehicle->plate_number;
            
            $labels[$vehicle->id] = $plateNumber;
        }
        
        return $labels;
    }

    /**
     * Validate that selected vehicles are available for assignment
     */
    public static function validateVehicleAvailability(array $selectedVehicleIds, ?string $currentContractId = null): array
    {
        $availableVehicles = self::getAvailableVehicles($currentContractId);
        $availableIds = $availableVehicles->pluck('id')->toArray();
        
        $invalidVehicles = array_diff($selectedVehicleIds, $availableIds);
        
        return [
            'valid' => empty($invalidVehicles),
            'invalid_ids' => $invalidVehicles,
            'available_ids' => $availableIds
        ];
    }

    /**
     * Update contract statuses based on current date
     * This should be called periodically or when viewing contracts
     */
    public static function updateContractStatuses(): void
    {
        $now = now();
        
        // Update expired contracts
        VehicleContract::where('contract_end_date', '<', $now)
            ->whereNotIn('status', ['draft', 'inactive'])
            ->update(['status' => 'expired']);
            
        // Update contracts that should be active
        VehicleContract::where('contract_start_date', '<=', $now)
            ->where('contract_end_date', '>=', $now)
            ->whereNotNull('minimum_amount')
            ->whereNotNull('maximum_amount')
            ->where('status', '!=', 'inactive')
            ->update(['status' => 'active']);
    }
}