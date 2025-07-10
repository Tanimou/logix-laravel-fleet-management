<?php

namespace App\Filament\User\Resources\LeasingContractResource\Pages;

use App\Filament\User\Resources\LeasingContractResource;
use App\Models\LeasingContract;
use App\Models\Vehicle;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLeasingContract extends EditRecord
{
    protected static string $resource = LeasingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load the current vehicle IDs for the form
        $data['vehicle_ids'] = $this->record->vehicles()->pluck('id')->toArray();
        
        // Set the location_type based on the contract_option
        if (isset($data['contract_option'])) {
            $option = \App\Models\ContractOption::find($data['contract_option']);
            
            if ($option) {
                // Set rent_type based on contract option
                if ($option->name === 'Loyer Fixe Mensuel') {
                    $data['location_type'] = \App\Enums\LocationTypeEnum::FIXED->value;
                } elseif ($option->name === 'Loyer Variable Basé sur l\'Utilisation') {
                    $data['location_type'] = \App\Enums\LocationTypeEnum::VARIABLE_USAGE->value;
                } elseif ($option->name === 'Loyer Basé sur un Pourcentage du Chiffre d\'Affaires généré') {
                    $data['location_type'] = \App\Enums\LocationTypeEnum::VARIABLE_REVENUE->value;
                    $data['location_type'] = \App\Enums\LocationTypeEnum::VARIABLE_REVENUE->value;
                } elseif ($option->name === 'Loyer basé sur Chiffre d\'Affaires et Taux d\'Intérêt') {
                    $data['location_type'] = \App\Enums\LocationTypeEnum::FINANCIAL_ADVANCE->value;
                }
            }
        }
        
        return $data;
    }

    protected function afterSave(): void
    {
        $selectedVehicleIds = $this->form->getState()['vehicle_ids'];
        
        // Unassign vehicles that are no longer in the selection
        Vehicle::where('leasing_contract_id', $this->record->id)
            ->whereNotIn('id', $selectedVehicleIds)
            ->update(['leasing_contract_id' => null]);

        // Assign the selected vehicles to the current contract
        Vehicle::whereIn('id', $selectedVehicleIds)
            ->update(['leasing_contract_id' => $this->record->id]);
    }

    protected function afterDelete(): void
    {
        // When deleting a contract, unassign all vehicles
        Vehicle::where('leasing_contract_id', $this->record->id)->update(['leasing_contract_id' => null]);
    }
}
