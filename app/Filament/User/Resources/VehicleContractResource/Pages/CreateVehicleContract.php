<?php

namespace App\Filament\User\Resources\VehicleContractResource\Pages;

use App\Filament\User\Resources\VehicleContractResource;
use App\Models\Fleet;
use App\Services\LoggingService;
use App\Services\VehicleAvailabilityService;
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
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Validate vehicle availability before creating
        if (!empty($data['selected_vehicles'])) {
            $validation = VehicleAvailabilityService::validateVehicleAvailability($data['selected_vehicles']);
            
            if (!$validation['valid']) {
                // Show error notification
                Notification::make()
                    ->title('Véhicules non disponibles')
                    ->body('Certains véhicules sélectionnés sont déjà dans un contrat actif.')
                    ->danger()
                    ->send();
                    
                // Stop the creation process
                $this->halt();
            }
        }
        
        // Validate date constraints
        $startDate = $data['contract_start_date'];
        $endDate = $data['contract_end_date'];
        $now = now();
        
        if ($startDate >= $endDate) {
            Notification::make()
                ->title('Dates invalides')
                ->body('La date de début du contrat doit être antérieure à la date de fin du contrat.')
                ->danger()
                ->send();
            $this->halt();
        }
        
        if ($endDate <= $now) {
            Notification::make()
                ->title('Contrat expiré')
                ->body('Vous ne pouvez pas créer de contrat expiré.')
                ->danger()
                ->send();
            $this->halt();
        }
        
        if ($startDate > $now) {
            Notification::make()
                ->title('Contrat futur')
                ->body('Contrat futur non géré.')
                ->danger()
                ->send();
            $this->halt();
        }
        
        // Validate financial constraints
        if (isset($data['minimum_amount']) && isset($data['maximum_amount'])) {
            if ($data['minimum_amount'] > $data['maximum_amount']) {
                Notification::make()
                    ->title('Montants invalides')
                    ->body('Le montant minimum doit être inférieur ou égal au montant maximum.')
                    ->danger()
                    ->send();
                $this->halt();
            }
        }
        
        return $data;
    }
    
    // Handle vehicle IDs that are selected through the form
    protected function handleRecordCreation(array $data): Model
    {
        // Extract selected vehicles and remove from data
        $selectedVehicles = $data['selected_vehicles'] ?? [];
        unset($data['selected_vehicles']);
        
        // Validate that we have vehicles selected
        if (empty($selectedVehicles)) {
            Notification::make()
                ->title('Aucun véhicule sélectionné')
                ->body('Veuillez sélectionner au moins un véhicule.')
                ->danger()
                ->send();
            $this->halt();
        }
        
        // Determine status based on whether min/max amounts are provided
        if (!isset($data['minimum_amount']) || !isset($data['maximum_amount']) || 
            $data['minimum_amount'] === null || $data['maximum_amount'] === null) {
            $data['status'] = 'draft';
        } else {
            // Contract has financial details, set appropriate status based on dates
            $now = now();
            $startDate = $data['contract_start_date'];
            $endDate = $data['contract_end_date'];
            
            if ($endDate < $now) {
                $data['status'] = 'expired';
            } elseif ($startDate <= $now && $endDate >= $now) {
                $data['status'] = 'active';
            } else {
                $data['status'] = 'draft';
            }
        }
        
        // Create the contract
        $contract = static::getModel()::create($data);
        
        // Create fleet with selected vehicles
        Fleet::create([
            'company_account_id' => Auth::user()->company_account_id,
            'vehicle_contract_id' => $contract->id,
            'vehicle_ids' => $selectedVehicles,
        ]);
        
        // Log the contract creation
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
            ->title('Contrat créé')
            ->body('Le contrat de véhicule a été créé avec succès.');
    }
}