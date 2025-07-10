<?php

namespace App\Filament\User\Resources\LeasingContractResource\Pages;

use App\Filament\User\Resources\LeasingContractResource;
use App\Models\Vehicle;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateLeasingContract extends CreateRecord
{
    protected static string $resource = LeasingContractResource::class;
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    protected function afterCreate(): void
    {
        // Get the vehicle IDs from the form data
        $vehicleIds = $this->data['vehicle_ids'] ?? [];
        
        if (!empty($vehicleIds)) {
            // Assign vehicles to this leasing contract (one-to-many relationship)
            Vehicle::whereIn('id', $vehicleIds)->update(['leasing_contract_id' => $this->record->id]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['location_type'] = $data['location_type'] ?? null;
        // Remove vehicle_ids from the data since it's not a direct column
        unset($data['vehicle_ids']);
        
        return $data;
    }
}
