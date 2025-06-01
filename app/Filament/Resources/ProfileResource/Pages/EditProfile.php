<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/ProfileResource/Pages/EditProfile.php

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Filament\Resources\ProfileResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class EditProfile extends EditRecord
{
    protected static string $resource = ProfileResource::class;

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
        Log::info('Profile update data:', ['data' => $data]);
        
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
        
        // Log the final processed data
        Log::info('Formatted profile data for update:', [
            'id' => $this->record->id,
            'profile_name' => $data['profile_name'] ?? 'Not set',
            'company_account_id' => $data['company_account_id'],
            'is_manager' => $data['is_manager'] ?? false,
            'permissions_count' => count($data['permissions']),
            'vehicles_count' => count($data['vehicles']),
        ]);
        
        return $data;
    }
    
    public function mount($record): void
    {
        parent::mount($record);
        
        // Fill the form with existing permissions using the static method in ProfileResource
        $this->form = static::getResource()::fillForm($this->form, $this->record);
        
        Log::info('Form mounted and filled for profile:', [
            'profile_id' => $this->record->id,
            'form_state' => $this->form->getState()
        ]);
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}