<?php

namespace App\Filament\User\Resources\CompanyAccountSettingsResource\Pages;

use App\Filament\User\Resources\CompanyAccountSettingsResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CreateCompanyAccountSettings extends CreateRecord
{
    protected static string $resource = CompanyAccountSettingsResource::class;
    
    // Redirect to the list after creating
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    
    // Set the company account ID from the authenticated user
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['company_account_id'] = Auth::user()->company_account_id;
        
        return $data;
    }
    
    // Hook that runs after the record is created but before redirect
    protected function afterCreate(): void
    {
        // Get the record that was just created
        $record = $this->record;
        
        // Get the data from the form
        $data = $this->form->getState();
        
        Log::info('Creating company account settings', [
            'record_id' => $record->id,
            'company_account_id' => $record->company_account_id,
            'data' => $data
        ]);
        
        // Sync the settings
        $this->syncSettings($record, $data);
    }
    
    // Helper method to update settings JSON in the database
    protected function syncSettings($record, array $data): void
    {
        $settings = $record->settings ?? [];
        
        // Sync driver settings
        // if (!empty($data['driver_settings_enabled'])) {
            $settings['driver_remainder_max'] = [
                'enabled' => true,

                'remainder_max' => $data['driver_remainder_max'] ?? null,
                'block_motor' => $data['driver_block_motor'] ?? false,
            ];
        // } else {
        //     // Remove driver settings if disabled
        //     unset($settings['driver_remainder_max']);
        // }
        
        // Sync working hours settings
        // if (!empty($data['working_hours_enabled'])) {
            $settings['working_hours'] = [
                'start_time' => $data['work_start_time'] ?? null,
                'end_time' => $data['work_end_time'] ?? null,
            ];
        // } else {
        //     // Remove working hours settings if disabled
        //     unset($settings['working_hours']);
        // }
        
        // Sync vehicle settings
        // if (!empty($data['vehicle_settings_enabled'])) {
            $settings['speed_limit_setting'] = [
                'enabled' => true,

                'speed_limit' => $data['speed_limit'] ?? null,
            ];
        // } else {
        //     // Remove vehicle settings if disabled
        //     unset($settings['speed_limit_setting']);
        // }
        // sync mileage settings
                // sync mileage maintenance settings
                if (!empty($data['mileage_maintenance_enabled'])) {
                    $settings['mileage_maintenance'] = [
                        'threshold' => $data['mileage_threshold'] ?? null,
                    ];
                } else {
        
                    unset($settings['mileage_maintenance']);
                }
        
        // Save the updated settings back to the database
        $record->settings = $settings;
        $record->save();
        
        Log::info('Settings updated for company account', [
            'company_account_id' => $record->company_account_id,
            'settings' => $settings,
        ]);
    }
}
