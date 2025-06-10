<?php

namespace App\Filament\User\Resources\CompanyAccountSettingsResource\Pages;

use App\Filament\User\Resources\CompanyAccountSettingsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EditCompanyAccountSettings extends EditRecord
{
    protected static string $resource = CompanyAccountSettingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    // Override to fill form with existing settings
    public function mount(int|string $record): void
    {
        parent::mount($record);
        
        // Check if the user is allowed to edit this record
        $companyAccountId = Auth::user()->company_account_id;
        if ($this->record->company_account_id != $companyAccountId) {
            // Redirect to 403 if trying to edit another company's settings
            abort(403, 'You are not authorized to edit these settings.');
        }
        
        // Fill the form with the appropriate settings from the JSON
        $this->form = CompanyAccountSettingsResource::fillForm($this->form, $this->record);
    }
    
    // Hook that runs after the record is updated but before redirect
    protected function afterSave(): void
    {
        // Get the data from the form
        $data = $this->form->getState();
        
        Log::info('Updating company account settings', [
            'record_id' => $this->record->id,
            'company_account_id' => $this->record->company_account_id,
            'data' => $data
        ]);
        
        // Sync the settings
        $this->syncSettings($this->record, $data);
    }
    
    // Helper method to update settings JSON in the database
    protected function syncSettings($record, array $data): void
    {
        $settings = $record->settings ?? [];
                // Helper function to parse JSON string if needed
                $parseJson = function($value) {
                    if (is_string($value) && !empty($value)) {
                        $decoded = json_decode($value, true);
                        return $decoded !== null ? $decoded : $value;
                    }
                    return $value;
                };
                
                // Convert any string-format JSON to arrays
                foreach ($settings as $key => $value) {
                    $settings[$key] = $parseJson($value);
                }
        // Sync driver settings
            $existingDriver = $settings['driver_remainder_max'] ?? [];
            if (!is_array($existingDriver)) $existingDriver = [];
            $existingDriver['remainder_max'] = $data['driver_remainder_max'] ?? null;
            $existingDriver['block_motor'] = !empty($data['driver_block_motor']) ? true : false;
            $settings['driver_remainder_max'] = $existingDriver;
        
        // Sync working hours settings
            $settings['working_hours'] = [
                'start_time' => $data['work_start_time'] ?? null,
                'end_time' => $data['work_end_time'] ?? null,
            ];
        
        // Sync vehicle settings
            $existingVehicle = $settings['speed_limit_setting'] ?? [];
            if (!is_array($existingVehicle)) $existingVehicle = [];
            $existingVehicle['speed_limit'] = $data['speed_limit'] ?? null;
            $settings['speed_limit_setting'] = $existingVehicle;
        
                // sync mileage maintenance settings
                if (!empty($data['mileage_maintenance_enabled'])) {
                    $settings['mileage_maintenance'] = [
                        'threshold' => $data['mileage_threshold'] ?? null,
                    ];
                } else {
        
                    unset($settings['mileage_maintenance']);
                }
        // Sync okontrol parameters
        $existingOkontrol = $settings['okontrol_params'] ?? [];
        if (!is_array($existingOkontrol)) $existingOkontrol = [];
        $existingOkontrol['okontrol_user'] = $data['okontrol_user'] ?? null;
        $existingOkontrol['okontrol_password'] = $data['okontrol_password'] ?? null;
        $settings['okontrol_params'] = $existingOkontrol;
        
        // Sync fleeti parameters
        $existingFleeti = $settings['fleeti_params'] ?? [];
        if (!is_array($existingFleeti)) $existingFleeti = [];
        $existingFleeti['fleeti_api_key'] = $data['fleeti_api_key'] ?? null;
        $existingFleeti['fleeti_timezone'] = $data['fleeti_timezone'] ?? null;
        $settings['fleeti_params'] = $existingFleeti;

        // Sync optimum parameters
        $existingOptimum = $settings['optimum_params'] ?? [];
        if (!is_array($existingOptimum)) $existingOptimum = [];
        $existingOptimum['optimum_client_id'] = $data['optimum_client_id'] ?? null;
        $existingOptimum['optimum_client_secret'] = $data['optimum_client_secret'] ?? null;
        $settings['optimum_params'] = $existingOptimum;

        // Sync wave parameters
        $existingWave = $settings['wave_params'] ?? [];
        if (!is_array($existingWave)) $existingWave = [];
        $existingWave['wave_api_key'] = $data['wave_api_key'] ?? null;
        $existingWave['wave_webhook_secret'] = $data['wave_webhook_secret'] ?? null;
        $settings['wave_params'] = $existingWave;

        // Sync trip settings
        $existingTrip = $settings['trip_settings'] ?? [];
        if (!is_array($existingTrip)) $existingTrip = [];
        $existingTrip['x-api-key'] = $data['x-api-key'] ?? null;
        $existingTrip['x-client_id'] = $data['x-client_id'] ?? null;
        $existingTrip['x-partner_id'] = $data['x-partner_id'] ?? null;
        $settings['trip_settings'] = $existingTrip;

        // Sync tracksafe settings
        $existingTracksafe = $settings['tracksafe_params'] ?? [];
        if (!is_array($existingTracksafe)) $existingTracksafe = [];
        $existingTracksafe['tracksafe_username'] = $data['tracksafe_username'] ?? null;
        $existingTracksafe['tracksafe_password'] = $data['tracksafe_password'] ?? null;
        $settings['tracksafe_params'] = $existingTracksafe;
        // Save the updated settings back to the database
        $record->settings = $settings;
        $record->save();
        
        Log::info('Settings updated for company account', [
            'company_account_id' => $record->company_account_id,
            'settings' => $settings,
        ]);
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
