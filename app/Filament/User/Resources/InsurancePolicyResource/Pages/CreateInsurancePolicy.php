<?php

namespace App\Filament\User\Resources\InsurancePolicyResource\Pages;

use App\Filament\User\Resources\InsurancePolicyResource;
use App\Models\InsurancePolicyVehicle;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class CreateInsurancePolicy extends CreateRecord
{
    protected static string $resource = InsurancePolicyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Generate a reference for the insurance policy
        $referenceName = substr($data['policy_number'], 0, 5);
        
        // Get the insurance company name
        $companyName = \App\Models\InsuranceCompany::find($data['insurance_company_id'])->name ?? 'INS';
        $companyCode = strtoupper(substr($companyName, 0, 3));
        
        // Format the end date for the reference
        $endDate = new \DateTime($data['end_date']);
        $endDateFormatted = $endDate->format('dmY');
        
        // Create the reference
        $data['reference'] = $referenceName . '-' . $companyCode . '-' . $endDateFormatted;
        
        // Ensure created_at has a value
        if (!isset($data['created_at'])) {
            $data['created_at'] = now();
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        // Extract vehicles data before removing it from the main data array
        $vehicles = $data['vehicles'] ?? [];
        unset($data['vehicles']);
        
        // Create the insurance policy
        $record = static::getModel()::create($data);
        
        // Associate vehicles with the created policy
        foreach ($vehicles as $vehicleId) {
            // Create the relationship in the pivot table
            InsurancePolicyVehicle::create([
                'insurance_policy_id' => $record->id,
                'vehicle_id' => $vehicleId,
            ]);
            
            // Update the vehicle with the insurance policy ID
            $vehicle = \App\Models\Vehicle::find($vehicleId);
            if ($vehicle) {
                $vehicle->insurance_policy_id = $record->id;
                $vehicle->save();
            }
        }

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
