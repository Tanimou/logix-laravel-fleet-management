<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\CompanyAccountSettings;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class VehicleBlockingService
{
    /**
     * Check if vehicle blocking is enabled for the current company
     *
     * @return bool
     */
    public function isVehicleBlockingEnabled(): bool
    {
        $user = Auth::user();
        
        if (!$user || !$user->company_account_id) {
            return false;
        }
        
        // Get company account settings
        $settings = CompanyAccountSettings::where('company_account_id', $user->company_account_id)->first();
        
        if (!$settings || !isset($settings->settings['vehicle_blocking']['enabled'])) {
            return false;
        }
        
        return (bool) $settings->settings['vehicle_blocking']['enabled'];
    }
    
    /**
     * Block a vehicle by changing its vehicle_state to 'blocked'
     *
     * @param Vehicle $vehicle
     * @return bool
     */
    public function blockVehicle(Vehicle $vehicle): bool
    {
        // Check if blocking is enabled
        if (!$this->isVehicleBlockingEnabled()) {
            Notification::make()
                ->title('Blocage de véhicule non activé')
                ->body('Le blocage de véhicule n\'est pas activé pour votre entreprise.')
                ->danger()
                ->send();
                
            return false;
        }
        
        // Update vehicle state
        $vehicle->vehicle_state = 'blocked';
        $vehicle->save();
        
        // Log the action
        Log::info('Vehicle blocked', [
            'user_id' => Auth::id(),
            'vehicle_id' => $vehicle->id,
            'previous_state' => $vehicle->getOriginal('vehicle_state')
        ]);
        
        return true;
    }
    
    /**
     * Unblock a vehicle by changing its vehicle_state back to normal
     *
     * @param Vehicle $vehicle
     * @return bool
     */
    public function unblockVehicle(Vehicle $vehicle): bool
    {
        // Check if blocking is enabled
        if (!$this->isVehicleBlockingEnabled()) {
            Notification::make()
                ->title('Blocage de véhicule non activé')
                ->body('Le blocage de véhicule n\'est pas activé pour votre entreprise.')
                ->danger()
                ->send();
                
            return false;
        }
        
        // Only unblock if currently blocked
        if ($vehicle->vehicle_state !== 'blocked') {
            Notification::make()
                ->title('Véhicule non bloqué')
                ->body('Ce véhicule n\'est pas bloqué actuellement.')
                ->warning()
                ->send();
                
            return false;
        }
        
        // Update vehicle state to available
        $vehicle->vehicle_state = 'available';
        $vehicle->save();
        
        // Log the action
        Log::info('Vehicle unblocked', [
            'user_id' => Auth::id(),
            'vehicle_id' => $vehicle->id,
            'previous_state' => 'blocked'
        ]);
        
        return true;
    }
    
    /**
     * Check if a vehicle is blocked
     *
     * @param Vehicle $vehicle
     * @return bool
     */
    public function isVehicleBlocked(Vehicle $vehicle): bool
    {
        return $vehicle->vehicle_state === 'blocked';
    }
    
    /**
     * Check if the current user has permission to block/unblock vehicles
     *
     * @return bool
     */
    public function userCanBlockVehicles(): bool
    {
        $user = Auth::user();
        
        // Super users (admins) always have permission
        if ($user->is_super_user) {
            return true;
        }
        
        // Check profile and permissions
        if ($user->profile) {
            // Check if user has any permissions for vehicle module
            $permissions = $user->profile->permissions ?? [];
            
            foreach ($permissions as $permission) {
                // Check for vehicle module with admin permission level
                if (
                    // Check if this is the vehicle module
                    (($permission['module_code'] ?? '') === 'suivi_vehicles' || 
                     ($permission['code'] ?? '') === 'vehicles') && 
                    // Check if user has admin level permission
                    ($permission['permission'] ?? '') === 'admin'
                ) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Get all blocked vehicles for the current company
     * 
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getBlockedVehicles()
    {
        $user = Auth::user();
        
        if (!$user || !$user->company_account_id) {
            return collect();
        }
        
        return Vehicle::where('company_account_id', $user->company_account_id)
            ->where('vehicle_state', 'blocked')
            ->get();
    }
}
