<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/ProfileResource/Pages/CreateProfile.php

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Filament\Resources\ProfileResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class CreateProfile extends CreateRecord
{
    protected static string $resource = ProfileResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Log::info('Profile creation data:', ['data' => $data]);
 $data['id'] = (string) Str::uuid();
        // Validate that we have permissions
        if (!isset($data['permissions']) || !is_array($data['permissions']) || empty($data['permissions'])) {
            Notification::make()
                ->title('Erreur de validation')
                ->body('Veuillez sélectionner au moins un module avec des permissions.')
                ->danger()
                ->send();
                
            $this->halt();
        }
        
        // Process permissions to match expected database format
        $formattedPermissions = [];
        foreach ($data['permissions'] as $modulePermission) {
            // Validate required fields
            if (!isset($modulePermission['code']) || !isset($modulePermission['permission'])) {
                Notification::make()
                    ->title('Erreur de validation')
                    ->body('Information de module incomplète.')
                    ->danger()
                    ->send();
                    
                $this->halt();
            }
            
            // Extract and validate module data
            $formattedPermissions[] = [
                'module_id' => $modulePermission['id'] ?? null,
                'module_code' => $modulePermission['code'],
                'permission' => $modulePermission['permission'],
            ];
        }
        
        // Replace permissions with formatted version
        $data['permissions'] = $formattedPermissions;
        
        // Validate that vehicles are selected
        if (!isset($data['vehicles']) || !is_array($data['vehicles']) || empty($data['vehicles'])) {
            Notification::make()
                ->title('Erreur de validation')
                ->body('Veuillez sélectionner au moins un véhicule.')
                ->danger()
                ->send();
                
            $this->halt();
        }
        
        // Validate company account
        if (!isset($data['company_account_id']) || !$data['company_account_id']) {
            Notification::make()
                ->title('Erreur de validation')
                ->body('Veuillez sélectionner une compagnie.')
                ->danger()
                ->send();
                
            $this->halt();
        }
        
        // Set default for is_manager if not set
        if (!isset($data['is_manager'])) {
            $data['is_manager'] = false;
        }

        // Log the final processed data
        Log::info('Formatted profile data for creation:', [
            'profile_name' => $data['profile_name'] ?? 'Not set',
            'company_account_id' => $data['company_account_id'],
            'is_manager' => $data['is_manager'],
            'permissions_count' => count($data['permissions']),
            'vehicles_count' => count($data['vehicles']),
        ]);
        
        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    

}