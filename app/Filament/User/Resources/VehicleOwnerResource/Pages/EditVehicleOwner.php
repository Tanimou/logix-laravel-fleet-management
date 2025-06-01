<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleOwnerResource/Pages/EditVehicleOwner.php

namespace App\Filament\User\Resources\VehicleOwnerResource\Pages;

use App\Filament\User\Resources\VehicleOwnerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVehicleOwner extends EditRecord
{
    protected static string $resource = VehicleOwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}