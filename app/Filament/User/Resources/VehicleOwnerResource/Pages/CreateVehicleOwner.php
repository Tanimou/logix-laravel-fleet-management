<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleOwnerResource/Pages/CreateVehicleOwner.php

namespace App\Filament\User\Resources\VehicleOwnerResource\Pages;

use App\Filament\User\Resources\VehicleOwnerResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Actions;

class CreateVehicleOwner extends CreateRecord
{
    protected static string $resource = VehicleOwnerResource::class;
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

}