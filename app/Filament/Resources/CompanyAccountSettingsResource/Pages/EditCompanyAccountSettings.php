<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/CompanyAccountSettingsResource/Pages/EditCompanyAccountSettings.php

namespace App\Filament\Resources\CompanyAccountSettingsResource\Pages;

use App\Filament\Resources\CompanyAccountSettingsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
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
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        Log::info('Original form data before fill:', ['data' => $data]);
        return $data;
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        Log::info('Company account settings update data:', ['data' => $data]);
        
        // Validate company account
        if (!isset($data['company_account_id']) || !$data['company_account_id']) {
            Notification::make()
                ->title('Erreur de validation')
                ->body('Veuillez sélectionner une compagnie.')
                ->danger()
                ->send();
                
            $this->halt();
        }
        
        // Get existing settings or create empty array
        $settings = $this->record->settings ?? [];
        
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
        
        // Update Okontrol parameters: only update 'enabled', preserve other keys
        $existingOkontrol = $settings['okontrol_params'] ?? [];
        if (!is_array($existingOkontrol)) $existingOkontrol = [];
        $existingOkontrol['enabled'] = (bool)($data['okontrol_enabled'] ?? false);
        $settings['okontrol_params'] = $existingOkontrol;

        // Update Fleeti parameters
        $existingFleeti = $settings['fleeti_params'] ?? [];
        if (!is_array($existingFleeti)) $existingFleeti = [];
        $existingFleeti['enabled'] = (bool)($data['fleeti_enabled'] ?? false);
        $settings['fleeti_params'] = $existingFleeti;

        // Update Optimum parameters
        $existingOptimum = $settings['optimum_params'] ?? [];
        if (!is_array($existingOptimum)) $existingOptimum = [];
        $existingOptimum['enabled'] = (bool)($data['optimum_enabled'] ?? false);
        $settings['optimum_params'] = $existingOptimum;

        // Update Wave parameters
        $existingWave = $settings['wave_params'] ?? [];
        if (!is_array($existingWave)) $existingWave = [];
        $existingWave['enabled'] = (bool)($data['wave_enabled'] ?? false);
        $settings['wave_params'] = $existingWave;

        // Update driver settings
        $existingDriver = $settings['driver_remainder_max'] ?? [];
        if (!is_array($existingDriver)) $existingDriver = [];
        $existingDriver['enabled'] = (bool)($data['driver_settings_enabled'] ?? false);
        $settings['driver_remainder_max'] = $existingDriver;

        // Update vehicle settings
        $existingVehicle = $settings['speed_limit_setting'] ?? [];
        if (!is_array($existingVehicle)) $existingVehicle = [];
        $existingVehicle['enabled'] = (bool)($data['vehicle_settings_enabled'] ?? false);
        $settings['speed_limit_setting'] = $existingVehicle;

        // Update trip settings
        $existingTrip = $settings['trip_settings'] ?? [];
        if (!is_array($existingTrip)) $existingTrip = [];
        $existingTrip['enabled'] = (bool)($data['trip_settings_enabled'] ?? false);
        $settings['trip_settings'] = $existingTrip;

        // Update vehicle blocking settings
        $existingVehicleBlocking = $settings['vehicle_blocking'] ?? [];
        if (!is_array($existingVehicleBlocking)) $existingVehicleBlocking = [];
        $existingVehicleBlocking['enabled'] = (bool)($data['vehicle_blocking_enabled'] ?? false);
        $settings['vehicle_blocking'] = $existingVehicleBlocking;

        // Update tracksafe settings
        $existingTrackSafe = $settings['tracksafe_params'] ?? [];
        if (!is_array($existingTrackSafe)) $existingTrackSafe = [];
        $existingTrackSafe['enabled'] = (bool)($data['tracksafe_enabled'] ?? false);
        $settings['tracksafe_params'] = $existingTrackSafe;
        // Set the settings on the data
        $data['settings'] = $settings;
        
        Log::info('Formatted settings for update:', [
            'company_account_id' => $data['company_account_id'],
            'settings_structure' => array_keys(array_filter($settings)),
        ]);
        
        return $data;
    }
    
    public function mount($record): void
    {
        parent::mount($record);
        
        // Fill the form with existing settings using the static method in Resource
        $this->form = static::getResource()::fillForm($this->form, $this->record);
        
        Log::info('Form mounted and filled for company account settings:', [
            'record_id' => $this->record->id,
            'form_state' => $this->form->getState()
        ]);
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}