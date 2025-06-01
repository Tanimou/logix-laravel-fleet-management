<?php

namespace App\Filament\User\Resources\VehicleContractResource\Pages;

use App\Filament\User\Resources\VehicleContractResource;
use App\Models\Fleet;
use App\Models\Vehicle;
use App\Services\LoggingService;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class EditVehicleContract extends EditRecord
{
    protected static string $resource = VehicleContractResource::class;
    
    // Store original data for comparison
    protected array $originalData = [];
    protected array $originalVehicleIds = [];

    protected function getHeaderActions(): array
    {
        $user = Auth::user();
        
        // Only super users or users with admin permission can delete contracts
        if ($user->is_super_user) {
            return [
                Actions\DeleteAction::make(),
            ];
        }
        
        // Check if user has admin permission in their profile
        if ($user->profile && $user->profile->permissions) {
            foreach ($user->profile->permissions as $permission) {
                if (($permission['permission'] ?? '') === 'admin') {
                    return [
                        Actions\DeleteAction::make(),
                    ];
                }
            }
        }
        
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Store original data for logging changes later
        $this->originalData = $this->record->toArray();
        
        // Get the vehicles associated with this contract
        $fleet = Fleet::where('vehicle_contract_id', $this->record->id)->first();
        if ($fleet) {
            $data['selected_vehicles'] = $fleet->vehicle_ids;
            $this->originalVehicleIds = $fleet->vehicle_ids;
        } else {
            $data['selected_vehicles'] = [];
            $this->originalVehicleIds = [];
        }
        
        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Extract selected vehicles and remove from data
        $selectedVehicles = $data['selected_vehicles'] ?? [];
        unset($data['selected_vehicles']);
        
        // Check date validity
        $now = now();
        $startDate = $data['contract_start_date'];
        $endDate = $data['contract_end_date'];
        
        // Update contract status based on dates and min/max values
        if (!isset($data['minimum_amount']) || !isset($data['maximum_amount']) || 
            $data['minimum_amount'] === null || $data['maximum_amount'] === null) {
            $data['status'] = $record->status === 'active' ? 'inactive' : 'draft';
        } else if ($endDate < $now) {
            $data['status'] = 'expired';
        } else if ($startDate <= $now && $endDate >= $now) {
            $data['status'] = $record->status === 'inactive' ? 'inactive' : 'active';
        }
        
        // Update the contract
        $record->update($data);
        
        // Update the fleet
        $fleet = Fleet::where('vehicle_contract_id', $record->id)->first();
        if ($fleet) {
            $fleet->update(['vehicle_ids' => $selectedVehicles]);
        } else if (!empty($selectedVehicles)) {
            Fleet::create([
                'company_account_id' => Auth::user()->company_account_id,
                'vehicle_contract_id' => $record->id,
                'vehicle_ids' => $selectedVehicles,
            ]);
        }
        
        // Log changes using the LoggingService
        $this->logChanges($record, $selectedVehicles);
        
        return $record;
    }
    
    protected function logChanges($contract, $vehicleIds): void
    {
        $user = Auth::user();
        $before = $this->originalData;
        $after = $contract->toArray();
        
        // Generate description based on changed fields
        $changes = [];
        
        // Check for changes in basic contract fields
        foreach (['title', 'contract_start_date', 'contract_end_date', 'minimum_amount', 'maximum_amount', 'status'] as $field) {
            if (isset($before[$field]) && isset($after[$field]) && $before[$field] != $after[$field]) {
                $displayName = match($field) {
                    'title' => 'titre',
                    'contract_start_date' => 'date de début',
                    'contract_end_date' => 'date de fin',
                    'minimum_amount' => 'montant minimum',
                    'maximum_amount' => 'montant maximum',
                    'status' => 'statut',
                    default => $field,
                };
                $changes[$displayName] = [
                    'before' => $before[$field],
                    'after' => $after[$field],
                ];
            }
        }
        
        // Check for changes in vehicle assignments
        $beforeVehicleIds = $this->originalVehicleIds;
        if ($beforeVehicleIds != $vehicleIds) {
            // Get plate numbers for easier reading
            $beforeVehicles = Vehicle::whereIn('id', $beforeVehicleIds)->get();
            $afterVehicles = Vehicle::whereIn('id', $vehicleIds)->get();
            
            $beforePlates = $beforeVehicles->map(function($v) {
                return $v->plate_number === 'PNP' ? $v->temporary_plate_number : $v->plate_number;
            })->toArray();
            
            $afterPlates = $afterVehicles->map(function($v) {
                return $v->plate_number === 'PNP' ? $v->temporary_plate_number : $v->plate_number;
            })->toArray();
            
            $changes['véhicules'] = [
                'before' => $beforePlates,
                'after' => $afterPlates,
            ];
        }
        
        // Only log if there are actual changes
        if (!empty($changes)) {
            $descriptions = [];
            foreach ($changes as $field => $change) {
                $descriptions[] = "L'utilisateur " . $user->full_name . " a changé le " . $field . 
                    " du contrat " . $contract->title . " de '" . 
                    (is_array($change['before']) ? implode(", ", $change['before']) : $change['before']) . 
                    "' à '" . 
                    (is_array($change['after']) ? implode(", ", $change['after']) : $change['after']) . "'.";
            }
            
            // Use logAction directly instead of logModelChanges
            LoggingService::logAction(
                $user,
                'update',
                $user->company_account_id,
                implode(' ', $descriptions),
                $contract->id,
                'fleet_contract',
                ['before' => $before, 'after' => $after]
            );
        }
    }
    
    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Vehicle Contract Updated')
            ->body('The vehicle contract has been updated successfully.');
    }
}