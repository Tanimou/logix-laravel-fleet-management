<?php

namespace App\Filament\VehicleOwner\Resources\LeasingContractResource\Pages;

use App\Filament\VehicleOwner\Resources\LeasingContractResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use App\Models\Vehicle;

class ViewLeasingContract extends ViewRecord
{
    protected static string $resource = LeasingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Get the vehicles associated with this contract
        $data['vehicle_ids'] = $this->record->vehicles()->pluck('id')->toArray();
        
        // Load financial details from the record
        if (isset($this->record->options) && is_array($this->record->options)) {
            // Get monthly amount from appropriate source based on contract type
            if (isset($this->record->options['fixed_rent_amount'])) {
                $data['monthly_amount'] = $this->record->options['fixed_rent_amount'];
            } elseif (isset($this->record->fixed_rent_amount)) {
                $data['monthly_amount'] = $this->record->fixed_rent_amount;
            } elseif (isset($this->record->options['minimum_guaranteed_rent'])) {
                $data['monthly_amount'] = $this->record->options['minimum_guaranteed_rent'];
            }
            
            // Set payment frequency based on periodicity
            if (isset($this->record->options['periodicity'])) {
                $data['payment_frequency'] = $this->record->options['periodicity'];
            } elseif (isset($this->record->periodicity)) {
                $data['payment_frequency'] = $this->record->periodicity;
            }
        }
        
        return $data;
    }
}
