<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/CompanyAccountSettingsResource/Pages/CreateCompanyAccountSettings.php

namespace App\Filament\Resources\CompanyAccountSettingsResource\Pages;

use App\Filament\Resources\CompanyAccountSettingsResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class CreateCompanyAccountSettings extends CreateRecord
{
    protected static string $resource = CompanyAccountSettingsResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Log::info('Company account settings creation data:', ['data' => $data]);
        
        // Validate company account
        if (!isset($data['company_account_id']) || !$data['company_account_id']) {
            Notification::make()
                ->title('Erreur de validation')
                ->body('Veuillez sélectionner une compagnie.')
                ->danger()
                ->send();
                
            $this->halt();
        }
        
        // Format the settings structure as JSON objects directly
        $settings = [];
        
        // Store Okontrol parameters if enabled
        if (!empty($data['okontrol_enabled'])) {
            $settings['okontrol_params'] = [
                'enabled' => (bool)($data['okontrol_enabled'] ?? false),
            ];
        }
        
        // Store Fleeti parameters if enabled
        if (!empty($data['fleeti_enabled'])) {
            $settings['fleeti_params'] = [
                'enabled' => (bool)($data['fleeti_enabled'] ?? false),
                // 'x-api-key' => $data['fleeti_api_key'] ?? '',
                // 'timezone' => $data['fleeti_timezone'] ?? 'Europe/Paris',
            ];
        }
        
        // Store Optimum parameters if enabled
        if (!empty($data['optimum_enabled'])) {
            $settings['optimum_params'] = [
                'enabled' => (bool)($data['optimum_enabled'] ?? false),
                // 'client_id' => $data['optimum_client_id'] ?? '',
                // 'client_secret' => $data['optimum_client_secret'] ?? '',
            ];
        }
        
        // Store Wave parameters if enabled
        if (!empty($data['wave_enabled'])) {
            $settings['wave_params'] = [
                'enabled' => (bool)($data['wave_enabled'] ?? false),
                // 'wave_api_key' => $data['wave_api_key'] ?? '',
                // 'wave_webhook_secret' => $data['wave_webhook_secret'] ?? '',
            ];
        }
        
        // Store driver recette settings
        if (!empty($data['driver_settings_enabled'])) {
            
            // Store driver remainder settings
            $settings['driver_remainder_max'] = [
                'enabled' => (bool)($data['driver_settings_enabled'] ?? false),
                // 'remainder_max' => (float)($data['driver_remainder_max'] ?? 0),
                // 'block_motor' => (bool)($data['driver_block_motor'] ?? false),
            ];
        }
        
        // Store vehicle speed limit settings
        if (!empty($data['vehicle_settings_enabled'])) {
            $settings['speed_limit_setting'] = [
                'enabled' => (bool)($data['vehicle_settings_enabled'] ?? false),
                // 'speed_limit' => $data['speed_limit'] ?? '',
            ];
        }

        // store trip settings
        if (!empty($data['trip_settings_enabled'])) {
            $settings['trip_settings'] = [
                'enabled' => (bool)($data['trip_settings_enabled'] ?? false),
                // 'x-partner-id' => $data['x-partner_id'] ?? '',
                // 'x-client-id' => $data['x-client_id'] ?? '',
                // 'x-api-key' => $data['x-api-key'] ?? '',
            ];
        }
        
        // Store vehicle blocking settings
        if (!empty($data['vehicle_blocking_enabled'])) {
            $settings['vehicle_blocking'] = [
                'enabled' => (bool)($data['vehicle_blocking_enabled'] ?? false),
            ];
        }

        // Store tracksafe settings
        if (!empty($data['tracksafe_enabled'])) {
            $settings['tracksafe_params'] = [
                'enabled' => (bool)($data['tracksafe_enabled'] ?? false),
                // 'api_key' => $data['tracksafe_api_key'] ?? '',
            ];
        }
        
        // Set the settings on the data
        $data['settings'] = $settings;
        
        // Check if at least one service is configured
        $hasServices = 
            !empty($settings['okontrol_params']) || 
            !empty($settings['fleeti_params']) || 
            !empty($settings['optimum_params']) ||
            !empty($settings['wave_params']) ||
            !empty($settings['driver_remainder_max']) ||
            !empty($settings['speed_limit_setting']) ||
            !empty($settings['trip_settings']) ||
            !empty($settings['vehicle_blocking']) ||
            !empty($settings['tracksafe_params']);

            
        if (!$hasServices) {
            Notification::make()
                ->title('Attention')
                ->body('Aucun service n\'a été configuré.')
                ->warning()
                ->send();
        }
        
        Log::info('Formatted settings for creation:', [
            'company_account_id' => $data['company_account_id'],
            'settings_structure' => array_keys($settings),
        ]);
        
        return $data;
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}