<?php

namespace App\Filament\User\Resources\ProfileResource\Pages;

use App\Filament\User\Resources\ProfileResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class CreateProfile extends CreateRecord
{
    protected static string $resource = ProfileResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Log::info('Profile creation data:', ['data' => $data]);
        
        $data['id'] = (string) Str::uuid();
        
        // Remove the selected_modules field before saving to database
        // (We only use it for UI selection, actual permissions are in the permissions array)
        unset($data['selected_modules']);
        
        // Format permissions to match expected database format
        $formattedPermissions = [];
        foreach ($data['permissions'] as $modulePermission) {
            $formattedPermissions[] = [
                'module_id' => $modulePermission['id'],
                'module_code' => $modulePermission['code'],
                'permission' => $modulePermission['permission'],
            ];
        }
        
        $data['permissions'] = $formattedPermissions;
        
        // Validate vehicles selection
        // if (!isset($data['vehicles']) || !is_array($data['vehicles']) || empty($data['vehicles'])) {
        //     Notification::make()
        //         ->title('Erreur de validation')
        //         ->body('Veuillez sélectionner au moins un véhicule.')
        //         ->danger()
        //         ->send();
                
        //     $this->halt();
        // }

        // Set company_account_id from authenticated user
        if (!isset($data['company_account_id'])) {
            $data['company_account_id'] = Auth::user()->company_account_id;
        }
        
        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}