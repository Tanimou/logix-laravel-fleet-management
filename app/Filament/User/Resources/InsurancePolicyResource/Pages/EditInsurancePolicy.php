<?php

namespace App\Filament\User\Resources\InsurancePolicyResource\Pages;

use App\Filament\User\Resources\InsurancePolicyResource;
use App\Models\InsurancePolicyVehicle;
use App\Models\Vehicle;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInsurancePolicy extends EditRecord
{
    protected static string $resource = InsurancePolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Extract vehicles data before removing it from the main data array
        $selectedVehicles = $data['vehicles'] ?? [];
        unset($data['vehicles']);
        
        return $data;
    }
    
    protected function afterSave(): void
    {
        $record = $this->record;
        $selectedVehicles = $this->data['vehicles'] ?? [];
        
        // Clear existing vehicle associations
        InsurancePolicyVehicle::where('insurance_policy_id', $record->id)->delete();
        
        // Reset insurance_policy_id for previously associated vehicles
        Vehicle::where('insurance_policy_id', $record->id)
            ->update(['insurance_policy_id' => null]);
        
        // Create new associations
        if (!empty($selectedVehicles)) {
            foreach ($selectedVehicles as $vehicleId) {
                // Create relation in pivot table
                InsurancePolicyVehicle::create([
                    'insurance_policy_id' => $record->id,
                    'vehicle_id' => $vehicleId,
                ]);
                
                // Update vehicle with insurance policy ID
                $vehicle = Vehicle::find($vehicleId);
                if ($vehicle) {
                    $vehicle->insurance_policy_id = $record->id;
                    $vehicle->save();
                }
            }
        }
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

}
