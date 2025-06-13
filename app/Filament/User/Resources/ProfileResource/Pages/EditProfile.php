<?php

namespace App\Filament\User\Resources\ProfileResource\Pages;

use App\Filament\User\Resources\ProfileResource;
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
        return $data;
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        Log::info('Profile update data:', ['data' => $data]);
        
        // Remove the selected_modules field before saving to database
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
        
        return $data;
    }
    
    public function mount($record): void
    {
        parent::mount($record);
        
        // Fill the form with existing data using the resource's fillForm method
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