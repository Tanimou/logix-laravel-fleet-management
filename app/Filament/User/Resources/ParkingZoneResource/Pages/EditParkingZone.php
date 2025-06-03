<?php

namespace App\Filament\User\Resources\ParkingZoneResource\Pages;

use App\Filament\User\Resources\ParkingZoneResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditParkingZone extends EditRecord
{
    protected static string $resource = ParkingZoneResource::class;

    protected static ?string $title = 'Modifier la Zone de Stationnement';

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Supprimer')
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Zone supprimée')
                        ->body('La zone de stationnement a été supprimée avec succès.')
                ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load the current vehicle IDs for this zone
        $data['vehicle_ids'] = $this->record->vehicles()->pluck('vehicle.id')->toArray();
        
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Remove vehicle_ids from data as it's handled separately
        unset($data['vehicle_ids']);
        
        return $data;
    }

    protected function afterSave(): void
    {
        // Handle vehicle association after the zone is saved
        $vehicleIds = $this->data['vehicle_ids'] ?? [];
        
        $this->record->vehicles()->sync($vehicleIds);
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Zone modifiée')
            ->body('La zone de stationnement a été modifiée avec succès.');
    }
}
