<?php

namespace App\Filament\User\Resources\LeasingContractResource\Pages;

use App\Filament\User\Resources\LeasingContractResource;
use App\Models\Vehicle;
use App\Models\CompanyAccount;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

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
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        $data['location_type'] = $data['location_type'] ?? null;
        // Remove vehicle_ids from the data since it's not a direct column
        unset($data['vehicle_ids']);
        $data['company_id'] = $company ? $company->id : null;
        return $data;
    }
}
