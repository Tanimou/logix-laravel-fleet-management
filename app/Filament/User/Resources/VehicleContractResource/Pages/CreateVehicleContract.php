<?php

namespace App\Filament\User\Resources\VehicleContractResource\Pages;

use App\Filament\User\Resources\VehicleContractResource;
use App\Models\Fleet;
use App\Services\LoggingService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class CreateVehicleContract extends CreateRecord
{
    protected static string $resource = VehicleContractResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    
    // Handle vehicle IDs that are selected through the form
    protected function handleRecordCreation(array $data): Model
    {
        // Extract selected vehicles and remove from data
        $selectedVehicles = $data['selected_vehicles'] ?? [];
        unset($data['selected_vehicles']);
        
        // Determine status based on whether min/max amounts are provided
        if (!isset($data['minimum_amount']) || !isset($data['maximum_amount']) || 
            $data['minimum_amount'] === null || $data['maximum_amount'] === null) {
            $data['status'] = 'draft';
        } else {
            $data['status'] = 'active';
        }
        
        // Create the contract
        $contract = static::getModel()::create($data);
        
        // Create fleet with selected vehicles
        if (!empty($selectedVehicles)) {
            Fleet::create([
                'company_account_id' => Auth::user()->company_account_id,
                'vehicle_contract_id' => $contract->id,
                'vehicle_ids' => $selectedVehicles,
            ]);
        }
        
        // Log the contract creation using logAction instead of logModelChanges
        LoggingService::logAction(
            Auth::user(),
            'Creation',
            Auth::user()->company_account_id,
            "L'utilisateur " . Auth::user()->full_name . " a créé le contrat de flotte " . $contract->title,
            $contract->id,
            'fleet_contract',
            ['before' => null, 'after' => $contract->toArray()]
        );
        
        return $contract;
    }
    
    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Vehicle Contract Created')
            ->body('The vehicle contract has been created successfully.');
    }
}