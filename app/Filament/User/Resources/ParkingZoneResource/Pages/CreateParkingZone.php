<?php

namespace App\Filament\User\Resources\ParkingZoneResource\Pages;

use App\Filament\User\Resources\ParkingZoneResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class CreateParkingZone extends CreateRecord
{
    protected static string $resource = ParkingZoneResource::class;

    protected static ?string $title = 'Créer une Zone de Stationnement';

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Ensure company_account_id is set
        $data['company_account_id'] = Auth::user()->company_account_id;
        $data['type'] = 'parking';
        
        // Remove vehicle_ids from data as it's handled separately
        unset($data['vehicle_ids']);
        
        return $data;
    }

    protected function afterCreate(): void
    {
        // Handle vehicle association after the zone is created
        $vehicleIds = $this->data['vehicle_ids'] ?? [];
        
        if (!empty($vehicleIds)) {
            $this->record->vehicles()->sync($vehicleIds);
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Zone de stationnement créée')
            ->body('La zone de stationnement a été créée avec succès.');
    }
}
